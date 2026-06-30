<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\SpkMeta;
use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Service scan-close SPK di pool (driver kembali ke pool, SPK selesai).
 *
 * Validasi:
 *   1. SPK ditemukan via meta (qr_token).
 *   2. SPK status = 'in_progress'.
 *   3. Event terakhir = 'unloaded' (sudah bongkar di depo).
 *   4. SPK milik current driver.
 *   5. GPS dalam radius pool.
 *
 * Side effect:
 *   - drv_tr_spk.drv_status         = 'closed'
 *   - drv_tr_spk.drv_date_end       = now
 *   - drv_tr_spk_meta.drv_closed_at / drv_close_lat / drv_close_lng
 *   - INSERT drv_tr_spk_event (event='scan_close', dest=pool)
 */
class ScanCloseSpkService
{
    public const POOL_RADIUS_METERS = ScanOpenSpkService::POOL_RADIUS_METERS;

    /**
     * @param  array{ qr_token:string, latitude:float, longitude:float, note?:?string }  $data
     * @return array{spk:Spk, distance_m:float}
     */
    public function execute(User $driver, array $data): array
    {
        $qr = trim((string) ($data['qr_token'] ?? ''));
        if ($qr === '') {
            throw ValidationException::withMessages([
                'qr_token' => 'qr_token wajib diisi untuk scan-close.',
            ]);
        }

        $meta = SpkMeta::query()
            ->where('drv_qr_token', $qr)
            ->with([
                'pool', 'spk.events',
                'spk.route.point1', 'spk.route.point2', 'spk.route.point3',
                'spk.route.point4', 'spk.route.point5', 'spk.route.point6',
                'spk.routeOverrides.newPoint',
            ])
            ->first();

        if (! $meta || ! $meta->spk) {
            throw ValidationException::withMessages([
                'qr_token' => 'SPK tidak ditemukan untuk QR yang diberikan.',
            ]);
        }

        $spk = $meta->spk;

        if ((int) $spk->drv_driver_id !== (int) $driver->id) {
            throw ValidationException::withMessages([
                'qr_token' => 'SPK ini bukan milik Anda.',
            ])->status(403);
        }

        if ($spk->drv_status !== Spk::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'qr_token' => "Status SPK saat ini '{$spk->drv_status}', tidak bisa di-scan-close.",
            ])->status(422);
        }

        // Cabang C (SPBU setelah DEPO): urutan akhir adalah ... unloaded → arrived_spbu → left_spbu
        // Cabang A/B (tanpa SPBU, atau SPBU sebelum DEPO): urutan akhir adalah ... arrived_depo → unloaded
        $spbuAfterDepo   = $spk->routeSpbuAfterDepo();
        $validLastEvent  = $spbuAfterDepo ? 'left_spbu' : 'unloaded';

        $lastEvent = $spk->events->sortByDesc('rec_datecreated')->first();
        if (! $lastEvent || $lastEvent->drv_event !== $validLastEvent) {
            $msg = $spbuAfterDepo
                ? 'Event terakhir bukan "left_spbu". Selesaikan pengisian BBM di SPBU dulu.'
                : 'Event terakhir bukan "unloaded". Selesaikan bongkar di depo dulu.';
            throw ValidationException::withMessages(['qr_token' => $msg])->status(422);
        }

        // Prereq lock: tanda_terima_no + ≥1 foto bukti wajib ada di event 'unloaded'.
        // Pada cabang C, $lastEvent adalah 'left_spbu' — cari event 'unloaded' secara eksplisit.
        $unloadedEvent = $spbuAfterDepo
            ? $spk->events->sortByDesc('rec_datecreated')->firstWhere('drv_event', 'unloaded')
            : $lastEvent;

        if ($unloadedEvent) {
            if (empty($unloadedEvent->drv_tanda_terima_no)) {
                throw ValidationException::withMessages([
                    'qr_token' => 'Nomor tanda terima belum diisi pada event "unloaded".',
                ])->status(422);
            }
            $hasPhoto = $unloadedEvent->proofs()->where('drv_type', 'photo')->exists();
            if (! $hasPhoto) {
                throw ValidationException::withMessages([
                    'qr_token' => 'Foto bukti pada event "unloaded" belum diunggah.',
                ])->status(422);
            }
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

        DB::transaction(function () use ($spk, $meta, $data, $distance, $actor) {
            $now = now();

            $spk->drv_status           = Spk::STATUS_CLOSED;
            $spk->drv_date_end         = $now;
            $spk->drv_nomor_rekening   = $data['nomor_rekening'] ?? null;
            $spk->rec_userupdated      = $actor;
            $spk->save();

            $meta->drv_closed_at   = $now;
            $meta->drv_close_lat   = $data['latitude'];
            $meta->drv_close_lng   = $data['longitude'];
            $meta->rec_userupdated = $actor;
            $meta->save();

            SpkEvent::create([
                'drv_spk_code'        => $spk->drv_spk_code,
                'drv_event'           => 'scan_close',
                'drv_dest_code'       => $meta->drv_pool_dest_code,
                'drv_latitude'        => $data['latitude'],
                'drv_longitude'       => $data['longitude'],
                'drv_distance_m'      => $distance,
                'drv_actor_loginname' => $actor,
                'drv_note'            => $data['note'] ?? null,
                'rec_areacode'        => (string) $spk->rec_areacode,
                'rec_comcode'         => (string) $spk->rec_comcode,
            ]);
        });

        // Update status CO Tracking di RCM (cross-DB, di luar transaction utama).
        // Jika RCM tidak bisa di-reach, scan_close tetap dianggap sukses —
        // dispatcher dapat update manual, atau job scheduler dapat retry.
        try {
            DB::connection('rcm')
                ->table('tr_kp_order_DN')
                ->where('kporderdn_spk', $spk->drv_spk_code)
                ->update(['status_co_tracking' => 1]);
        } catch (\Throwable $e) {
            Log::warning(
                "[ScanCloseSpkService] Gagal update status_co_tracking RCM " .
                "untuk SPK {$spk->drv_spk_code}: " . $e->getMessage()
            );
        }

        return [
            'spk'        => $spk->fresh([
                'driver', 'items', 'meta.pool', 'events',
                'route.point1', 'route.point2', 'route.point3',
                'route.point4', 'route.point5', 'route.point6',
                'routeOverrides.newPoint',
            ]),
            'distance_m' => $distance,
        ];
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
