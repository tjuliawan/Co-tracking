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

        return DB::transaction(function () use ($qr, $driver, $data) {
            $meta = SpkMeta::query()
                ->where('drv_qr_token', $qr)
                ->with(['pool'])
                ->first();

            if (! $meta) {
                throw ValidationException::withMessages([
                    'qr_token' => 'SPK tidak ditemukan untuk QR yang diberikan.',
                ]);
            }

            $spk = Spk::query()->lockForUpdate()->with([
                    'events', 'fromLonglat', 'destLonglat',
                    'route.point1', 'route.point2', 'route.point3',
                    'route.point4', 'route.point5', 'route.point6',
                    'routeOverrides.newPoint',
                ])->where('drv_spk_code', $meta->drv_spk_code)->first();

            if (! $spk) {
                throw ValidationException::withMessages([
                    'qr_token' => 'Data SPK utama tidak ditemukan.',
                ]);
            }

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

            // Tentukan event terakhir yang sah sebelum scan_close.
            //
            //   Cabang C (SPBU setelah DEPO): ... unloaded → arrived_spbu → left_spbu
            //   Cabang A/B (tanpa SPBU / SPBU sebelum DEPO): ... arrived_depo → unloaded
            //   Rute tanpa tujuan (mis. water tanker kembali ke titik asal):
            //     scan_open → loaded → [kembali] → scan_close   (last = loaded)
            $spbuAfterDepo  = $spk->routeSpbuAfterDepo();
            $hasDest        = !empty($spk->drv_dest_code);

            if ($spbuAfterDepo) {
                $validLastEvent = 'left_spbu';
            } elseif ($hasDest) {
                $validLastEvent = 'unloaded';
            } else {
                // Rute tanpa titik tujuan: driver muat di asal lalu langsung kembali.
                $validLastEvent = 'loaded';
            }

            $lastEvent = $spk->events->sortByDesc('rec_datecreated')->first();
            if (! $lastEvent || $lastEvent->drv_event !== $validLastEvent) {
                $msg = match ($validLastEvent) {
                    'left_spbu' => 'Event terakhir bukan "left_spbu". Selesaikan pengisian BBM di SPBU dulu.',
                    'unloaded'  => 'Event terakhir bukan "unloaded". Selesaikan bongkar di tujuan dulu.',
                    default     => 'Event terakhir bukan "loaded". Selesaikan proses muat terlebih dahulu.',
                };
                // Gunakan key 'incomplete_co_tracking' agar SpkController bisa
                // menyertakan error_type di response JSON — Android pakai ini
                // untuk menawarkan "Minta Approval Dispatcher" sebagai fallback.
                throw ValidationException::withMessages([
                    'incomplete_co_tracking' => [$msg],
                    'qr_token'               => [$msg],
                ])->status(422);
            }

            // Prereq lock: tanda_terima_no + ≥1 foto bukti wajib ada di event 'unloaded'
            // (hanya bila SPK punya tujuan pengiriman). Rute tanpa tujuan tidak memerlukan ini.
            if ($hasDest) {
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

            // drv_nomor_rekening TIDAK disentuh di sini — sudah diisi dari
            // RCM.ms_driver.drv_no_rek saat import SPK (lihat
            // ImportSpkFromRcmService::resolveDriver()) dan itu satu-satunya
            // sumber kebenaran; scan-close tidak boleh menimpanya lagi.
            $spk->drv_status           = Spk::STATUS_CLOSED;
            $spk->drv_date_end         = $now;
            $spk->drv_close_type       = Spk::CLOSE_TYPE_NORMAL;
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

            // Update status CO Tracking di RCM (cross-DB, di dalam block transaksi namun effect-nya langsung)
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
                    'driver', 'items', 'meta.pool', 'events', 'fromLonglat', 'destLonglat',
                    'route.point1', 'route.point2', 'route.point3',
                    'route.point4', 'route.point5', 'route.point6',
                    'routeOverrides.newPoint',
                ]),
                'distance_m' => $distance,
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
