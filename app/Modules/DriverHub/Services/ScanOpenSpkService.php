<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\SpkMeta;
use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service scan-open SPK di pool (driver klaim SPK).
 *
 * Input: qr_token ATAU manual_code + GPS lat/lng (+ optional vehicle_code).
 * Validasi:
 *   1. SPK ditemukan via meta.
 *   2. SPK belum kadaluarsa (drv_expires_at).
 *   3. Status SPK == 'issued'.
 *   4. Driver = suggested ATAU SPK ber-allow_reassign.
 *   5. GPS dalam radius pool (POOL_RADIUS_METERS).
 *
 * Side effect:
 *   - drv_tr_spk.drv_status        = 'accepted'
 *   - drv_tr_spk.drv_driver_id     = driver (overwrite kalau reassigned)
 *   - drv_tr_spk.drv_vehicle_code  = claimed vehicle (kalau dikirim)
 *   - drv_tr_spk.drv_date_start    = now
 *   - drv_tr_spk_meta.drv_accepted_at / drv_accept_lat / drv_accept_lng
 *   - INSERT drv_tr_spk_event (event='scan_open', dest=pool)
 */
class ScanOpenSpkService
{
    public const POOL_RADIUS_METERS = 500.0;

    /**
     * @param  array{
     *   qr_token?:?string, manual_code?:?string,
     *   latitude:float, longitude:float,
     *   vehicle_code?:?string
     * }  $data
     * @return array{spk:Spk, distance_m:float, idempotent:bool}
     */
    public function execute(User $driver, array $data): array
    {
        $qr     = isset($data['qr_token'])    ? trim((string) $data['qr_token']) : '';
        $manual = isset($data['manual_code']) ? strtoupper(trim((string) $data['manual_code'])) : '';

        if ($qr === '' && $manual === '') {
            throw ValidationException::withMessages([
                'code' => 'qr_token atau manual_code wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($qr, $manual, $driver, $data) {
            $meta = SpkMeta::query()
                ->when($qr !== '',     fn ($q) => $q->where('drv_qr_token', $qr))
                ->when($qr === '' && $manual !== '', function ($q) use ($manual) {
                    $q->where(function ($qq) use ($manual) {
                        $qq->where('drv_manual_code', $manual)
                           ->orWhere('drv_spk_code',  $manual);
                    });
                })
                ->with(['pool'])
                ->first();

            if (! $meta) {
                throw ValidationException::withMessages([
                    'code' => 'SPK tidak ditemukan untuk QR/manual code yang diberikan.',
                ]);
            }

            $spk = Spk::query()->lockForUpdate()
                ->where('drv_spk_code', $meta->drv_spk_code)
                ->first();
            if (! $spk) {
                throw ValidationException::withMessages([
                    'code' => 'Data SPK utama tidak ditemukan.',
                ]);
            }

            // Idempotent: driver yang sama scan ulang setelah accepted → return existing.
            if ($spk->drv_status === Spk::STATUS_ACCEPTED
                && (int) $spk->drv_driver_id === (int) $driver->id
            ) {
                return [
                    'spk'        => $spk->fresh([
                        'meta.pool', 'items', 'fromLonglat', 'destLonglat',
                        'route.point1', 'route.point2', 'route.point3',
                        'route.point4', 'route.point5', 'route.point6',
                        'routeOverrides.newPoint',
                    ]),
                    'distance_m' => 0.0,
                    'idempotent' => true,
                ];
            }

            if ($spk->drv_status === Spk::STATUS_ACCEPTED) {
                throw ValidationException::withMessages([
                    'code' => 'SPK sudah diklaim driver lain.',
                ])->status(422);
            }

            if ($spk->drv_status !== Spk::STATUS_ISSUED) {
                throw ValidationException::withMessages([
                    'code' => "Status SPK saat ini '{$spk->drv_status}', tidak bisa di-scan-open.",
                ])->status(422);
            }

            if ($meta->isExpired()) {
                $spk->drv_status      = Spk::STATUS_EXPIRED;
                $spk->rec_userupdated = $driver->usr_loginname;
                $spk->save();
                throw ValidationException::withMessages([
                    'code' => 'SPK sudah kadaluarsa (lewat drv_expires_at).',
                ])->status(422);
            }

            $isAssigned = (int) $spk->drv_driver_id === (int) $driver->id;
            $isSuggested = (int) $meta->drv_suggested_driver_id === (int) $driver->id;
            if (! $isAssigned && ! $isSuggested && ! $meta->drv_allow_reassign) {
                throw ValidationException::withMessages([
                    'code' => 'SPK ini bukan untuk Anda dan tidak boleh di-reassign.',
                ])->status(422);
            }

            $longlat = $meta->pool;
            if (! $longlat) {
                throw ValidationException::withMessages([
                    'pool' => 'Pool tidak memiliki koordinat di drv_tr_longlat.',
                ])->status(422);
            }

            $distance = $this->haversineMeters(
                (float) $longlat->drv_latitude,
                (float) $longlat->drv_longitude,
                (float) $data['latitude'],
                (float) $data['longitude'],
            );

            if (config('driverhub.enforce_geofence', true) && $distance > self::POOL_RADIUS_METERS) {
                throw ValidationException::withMessages([
                    'location' => sprintf(
                        'Anda %.1f meter dari pool. Maksimal %d meter.',
                        $distance,
                        (int) self::POOL_RADIUS_METERS,
                    ),
                ])->status(422);
            }

            $actor = (string) $driver->usr_loginname;
            $now = now();

            $spk->drv_status      = Spk::STATUS_ACCEPTED;
            $spk->drv_driver_id   = $driver->id;
            if (! empty($data['vehicle_code'])) {
                $spk->drv_vehicle_code = $data['vehicle_code'];
            }
            if ($spk->drv_date_start === null) {
                $spk->drv_date_start = $now;
            }
            $spk->rec_userupdated = $actor;
            $spk->save();

            $meta->drv_accepted_at = $now;
            $meta->drv_accept_lat  = $data['latitude'];
            $meta->drv_accept_lng  = $data['longitude'];
            $meta->rec_userupdated = $actor;
            $meta->save();

            SpkEvent::create([
                'drv_spk_code'        => $spk->drv_spk_code,
                'drv_event'           => 'scan_open',
                'drv_dest_code'       => $meta->drv_pool_dest_code,
                'drv_latitude'        => $data['latitude'],
                'drv_longitude'       => $data['longitude'],
                'drv_distance_m'      => $distance,
                'drv_actor_loginname' => $actor,
                'rec_areacode'        => (string) $spk->rec_areacode,
                'rec_comcode'         => (string) $spk->rec_comcode,
            ]);

            return [
                'spk'        => $spk->fresh([
                    'driver', 'items', 'meta.pool', 'events', 'fromLonglat', 'destLonglat',
                    'route.point1', 'route.point2', 'route.point3',
                    'route.point4', 'route.point5', 'route.point6',
                    'routeOverrides.newPoint',
                ]),
                'distance_m' => $distance,
                'idempotent' => false,
            ];
        });
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6_371_000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;
        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
