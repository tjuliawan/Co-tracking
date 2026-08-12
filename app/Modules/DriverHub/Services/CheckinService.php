<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\CheckinQrToken;
use App\Modules\DriverHub\Models\DriverInOutControl;
use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service check-in driver di pool (scan QR Pool sebelum boleh ambil SPK baru).
 *
 * Input: pool_code + GPS lat/lng. `pool_code` boleh isi salah satu dari:
 *   - Token QR rotasi (drv_checkin_qr_token.token, valid 5 menit, di-generate
 *     app web Absensi Driver) — dicoba lebih dulu.
 *   - Kode pool mentah (drv_tr_longlat.drv_code_longlat) — fallback untuk
 *     input manual (kamera rusak dsb), permanen, tidak pernah expired.
 * Validasi:
 *   1. pool_code (via token atau mentah) ditemukan & aktif (drv_codedesc = POOL).
 *   2. Driver tidak sedang punya SPK accepted/in_progress.
 *   3. GPS dalam radius pool (POOL_RADIUS_METERS).
 *
 * Side effect:
 *   - drv_inout_controll.register_status  = REGISTER_IN
 *   - drv_inout_controll.checkin_at/lat/lng/pool_code (selalu kode pool
 *     ASLI yang sudah di-resolve, bukan token mentah — checkin_pool_code
 *     punya FK ke drv_tr_longlat, token bukan nilai yang valid di situ)
 */
class CheckinService
{
    public const POOL_RADIUS_METERS = 500.0;

    /**
     * Toleransi multi-PC: kalau ada 2 layar nampilin QR pool yang sama dan
     * salah satu telat refresh (mis. tab browser di-throttle), token yang
     * BARU SAJA digantikan rotasi masih diterima selama beberapa detik ini
     * — supaya scan dari layar yang telat tidak gagal tanpa alasan jelas.
     * Lihat CheckinQrToken::previous_token & resolvePoolCode() di bawah.
     */
    public const GRACE_PERIOD_SECONDS = 180;

    /**
     * @param  array{pool_code:string, latitude:float, longitude:float}  $data
     * @return array{control:DriverInOutControl, distance_m:float, idempotent:bool}
     */
    public function execute(User $driver, array $data): array
    {
        $rawInput = trim((string) ($data['pool_code'] ?? ''));

        if ($rawInput === '') {
            throw ValidationException::withMessages([
                'pool_code' => 'Kode pool wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($rawInput, $driver, $data) {
            $actor = (string) $driver->usr_loginname;

            $poolCode = $this->resolvePoolCode($rawInput);

            $pool = Longlat::query()
                ->where('drv_code_longlat', $poolCode)
                ->where('drv_codedesc', Longlat::CODEDESC_POOL)
                ->where('rec_status', 1)
                ->first();

            if (! $pool) {
                throw ValidationException::withMessages([
                    'pool_code' => 'Kode pool tidak ditemukan atau tidak aktif.',
                ])->status(422);
            }

            $control = DriverInOutControl::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['driver_id' => $driver->id],
                    [
                        'register_status' => DriverInOutControl::REGISTER_OUT,
                        'rec_usercreate'   => $actor,
                        'rec_userupdated'  => $actor,
                    ],
                );

            // Baris lama (dibuat sebelum fix ini, atau lewat status() firstOrCreate)
            // bisa saja belum punya rec_usercreate — isi retroaktif + simpan di sini
            // (harus di-save() sekarang, karena jalur idempotent di bawah return lebih
            // awal sebelum save() normal di akhir method sempat jalan).
            if (empty($control->rec_usercreate)) {
                $control->rec_usercreate = $actor;
                $control->rec_userupdated = $actor;
                $control->save();
            }

            // Idempotent: driver yang sama check-in ulang HARI INI setelah sukses →
            // return existing tanpa update. SENGAJA ikut cek tanggal checkin_at
            // (bukan cuma register_status) — kalau cuma cek status, driver yang
            // checkin lalu TIDAK PERNAH dapat SPK (jadi tidak pernah auto-checkout
            // lewat SpkObserver) bakal terkunci selamanya di status IN, dan scan
            // ulang di hari-hari berikutnya selalu di-skip sebagai "sudah checkin"
            // padahal checkin_at-nya sudah basi berhari-hari. Lihat laporan bug:
            // driver checkin 7 Agu, checkin_at tidak pernah berubah walau scan
            // ulang tanggal 11-12 Agu.
            $checkedInToday = $control->register_status === DriverInOutControl::REGISTER_IN
                && $control->checkin_at !== null
                && $control->checkin_at->toDateString() === now()->wib()->toDateString();

            if ($checkedInToday) {
                return [
                    'control'    => $control,
                    'distance_m' => 0.0,
                    'idempotent' => true,
                ];
            }

            $hasActiveSpk = Spk::query()
                ->where('drv_driver_id', $driver->id)
                ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])
                ->exists();

            if ($hasActiveSpk) {
                throw ValidationException::withMessages([
                    'code' => 'Anda masih memiliki SPK aktif, tidak perlu check-in.',
                ])->status(422);
            }

            $distance = $this->haversineMeters(
                (float) $pool->drv_latitude,
                (float) $pool->drv_longitude,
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

            $control->register_status   = DriverInOutControl::REGISTER_IN;
            // Sengaja simpan wall-clock WIB langsung (bukan UTC seperti
            // kolom timestamp lain di sistem ini) — permintaan eksplisit
            // supaya drv_inout_controll.checkin_at gampang dibaca manual
            // dari DB tanpa perlu konversi. JANGAN ->wib() lagi saat
            // ditampilkan di dashboard Absensi Driver untuk kolom ini.
            $control->checkin_at        = now()->wib();
            $control->checkin_lat       = $data['latitude'];
            $control->checkin_lng       = $data['longitude'];
            $control->checkin_pool_code = $poolCode;
            $control->rec_userupdated   = $actor;
            $control->save();

            return [
                'control'    => $control->fresh(),
                'distance_m' => $distance,
                'idempotent' => false,
            ];
        });
    }

    /**
     * Driver pilih "Nanti Saja" di modal checkin — bukan check-in
     * sungguhan (tidak ada scan/geofence), murni mencatat bahwa driver
     * sudah lihat modal & menunda. register_status → SKIPPED, KECUALI
     * kalau driver ternyata sudah IN (jangan timpa checkin asli).
     *
     * @return array{control:DriverInOutControl}
     */
    public function skip(User $driver): array
    {
        return DB::transaction(function () use ($driver) {
            $actor = (string) $driver->usr_loginname;

            $control = DriverInOutControl::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['driver_id' => $driver->id],
                    [
                        'register_status' => DriverInOutControl::REGISTER_OUT,
                        'rec_usercreate'   => $actor,
                        'rec_userupdated'  => $actor,
                    ],
                );

            if (empty($control->rec_usercreate)) {
                $control->rec_usercreate = $actor;
            }

            if ($control->register_status !== DriverInOutControl::REGISTER_IN) {
                $control->register_status = DriverInOutControl::REGISTER_SKIPPED;
            }
            $control->rec_userupdated = $actor;
            $control->save();

            return ['control' => $control->fresh()];
        });
    }

    /**
     * Resolve input scan ke kode pool asli, coba berturut-turut:
     *   1. Token AKTIF sekarang (valid & belum expired).
     *   2. Token yang BARU SAJA digantikan rotasi (previous_token), asalkan
     *      rotasinya terjadi dalam GRACE_PERIOD_SECONDS terakhir — skenario
     *      multi-PC (layar lain sudah rotasi, layar ini masih nampilin yang
     *      lama sesaat). rec_dateupdated dipakai sebagai penanda "kapan
     *      rotasi terakhir terjadi" karena timpa baris ini selalu lewat
     *      save(), otomatis update timestamp itu.
     *   3. Fallback: kode pool mentah (drv_tr_longlat), untuk input manual.
     */
    private function resolvePoolCode(string $rawInput): string
    {
        $token = CheckinQrToken::query()
            ->where('token', $rawInput)
            ->where('expires_at', '>', now())
            ->first();

        if ($token) {
            return $token->pool_code;
        }

        $recentlyRotated = CheckinQrToken::query()
            ->where('previous_token', $rawInput)
            ->where('rec_dateupdated', '>', now()->subSeconds(self::GRACE_PERIOD_SECONDS))
            ->first();

        return $recentlyRotated?->pool_code ?? $rawInput;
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
