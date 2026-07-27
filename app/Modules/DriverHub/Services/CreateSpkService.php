<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkItem;
use App\Modules\DriverHub\Models\SpkMeta;
use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Membuat SPK baru di table modern (drv_tr_spk + drv_tr_spk_item +
 * drv_tr_spk_meta) sesuai flow single trip (sequence diagram).
 *
 * Aturan:
 *  - drv_status awal = 'issued' (belum diaccept driver via scan-open).
 *  - Pool diambil dari drv_tr_longlat yang ber-codedesc 'POOL'.
 *  - Titik asal/tujuan/pool semua reference ke drv_tr_longlat (merged table).
 *  - drv_tr_spk_meta menyimpan qr_token + manual_code + expires_at +
 *    suggested driver/vehicle + slot accepted/closed (diisi saat scan).
 */
class CreateSpkService
{
    public const DEFAULT_TTL_HOURS = 8;

    /**
     * @param  array{
     *   driver_id:int,
     *   pool_dest_code:string,
     *   from_dest_code:string,
     *   dest_code:string,
     *   vehicle_code?:?string,
     *   allow_reassign?:bool,
     *   expires_at?:?string,
     *   spk_date?:?string,
     *   dn_code?:?string,
     *   note?:?string,
     *   issuer_loginname?:?string,
     *   items?: array<int, array{
     *     product_code:string, product_desc?:?string,
     *     qty_plan?:?float, dntype_code?:?string, note?:?string
     *   }>
     * }  $data
     */
    public function execute(array $data): Spk
    {
        $driver = User::query()->where('id', $data['driver_id'])->first();
        if (! $driver) {
            throw ValidationException::withMessages([
                'driver_id' => 'Driver tidak ditemukan.',
            ]);
        }
        if ($driver->usr_rolecode !== 'driver' || ! $driver->isActive()) {
            throw ValidationException::withMessages([
                'driver_id' => 'User bukan driver aktif.',
            ]);
        }

        $pool = Longlat::query()->where('drv_code_longlat', $data['pool_dest_code'] ?? '')->first();
        if (! $pool) {
            throw ValidationException::withMessages([
                'pool_dest_code' => 'Pool tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        if (strtoupper((string) $pool->drv_codedesc) !== 'POOL') {
            throw ValidationException::withMessages([
                'pool_dest_code' => 'Titik yang dipilih bukan POOL (drv_codedesc != POOL).',
            ]);
        }

        $from = Longlat::query()->where('drv_code_longlat', $data['from_dest_code'])->first();
        if (! $from) {
            throw ValidationException::withMessages([
                'from_dest_code' => 'Titik asal tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        if (strtoupper((string) $from->drv_codedesc) !== 'PABRIK') {
            throw ValidationException::withMessages([
                'from_dest_code' => 'Titik asal harus berupa PABRIK (drv_codedesc = PABRIK).',
            ]);
        }

        $dest = Longlat::query()->where('drv_code_longlat', $data['dest_code'])->first();
        if (! $dest) {
            throw ValidationException::withMessages([
                'dest_code' => 'Titik tujuan tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        if (strtoupper((string) $dest->drv_codedesc) !== 'DEPO') {
            throw ValidationException::withMessages([
                'dest_code' => 'Titik tujuan harus berupa DEPO (drv_codedesc = DEPO).',
            ]);
        }

        if ($from->drv_code_longlat === $dest->drv_code_longlat) {
            throw ValidationException::withMessages([
                'dest_code' => 'Tujuan tidak boleh sama dengan titik asal.',
            ]);
        }

        // Konsistensi area: SPK mengikuti area driver (rec_areacode).
        $areaCode = (string) $driver->rec_areacode;
        $comCode  = (string) $driver->rec_comcode;

        $issuerLogin = $data['issuer_loginname'] ?? 'system';

        $expiresAt = isset($data['expires_at'])
            ? Carbon::parse($data['expires_at'])
            : now()->addHours(self::DEFAULT_TTL_HOURS);

        return DB::transaction(function () use ($data, $driver, $pool, $from, $dest, $areaCode, $comCode, $issuerLogin, $expiresAt) {
            $spk = Spk::create([
                'drv_spk_code'    => $this->generateSpkCode(),
                'drv_tr_dn_finalcode' => $data['dn_code'] ?? null,
                'drv_spk_date'    => isset($data['spk_date']) ? Carbon::parse($data['spk_date']) : now(),
                'drv_dn_date'     => null,
                'drv_date_start'  => null,
                'drv_date_end'    => null,
                'drv_driver_id'   => $driver->id,
                'drv_rcm_drv_id'  => $driver->rcm_drv_id,
                'drv_vehicle_code'=> $data['vehicle_code'] ?? null,
                'drv_from_code'   => $from->drv_code_longlat,
                'drv_dest_code'   => $dest->drv_code_longlat,
                'drv_km_start'    => null,
                'drv_km_end'      => null,
                'drv_bbm_qty'     => 0,
                'drv_bbm_value'   => 0,
                'drv_bbm_total'   => 0,
                'drv_status'      => Spk::STATUS_ISSUED,
                'drv_note'        => $data['note'] ?? null,
                'rec_areacode'    => $areaCode,
                'rec_comcode'     => $comCode,
                'rec_usercreated' => $issuerLogin,
                'rec_userupdated' => $issuerLogin,
            ]);

            SpkMeta::create([
                'drv_spk_code'              => $spk->drv_spk_code,
                'drv_qr_token'              => $this->generateQrToken(),
                'drv_manual_code'           => $this->generateManualCode(),
                'drv_expires_at'            => $expiresAt,
                'drv_allow_reassign'        => (bool) ($data['allow_reassign'] ?? false),
                'drv_pool_dest_code'        => $pool->drv_code_longlat,
                'drv_suggested_driver_id'   => $driver->id,
                'drv_suggested_vehicle_code'=> $data['vehicle_code'] ?? null,
                'rec_areacode'              => $areaCode,
                'rec_comcode'               => $comCode,
                'rec_usercreated'           => $issuerLogin,
                'rec_userupdated'           => $issuerLogin,
            ]);

            $itemsData = [];
            $now = now();
            foreach ($data['items'] ?? [] as $row) {
                if (empty($row['product_code'])) {
                    continue;
                }
                $itemsData[] = [
                    'drv_spk_id'       => $spk->id,
                    'drv_spk_code'     => $spk->drv_spk_code,
                    'drv_product_code' => $row['product_code'],
                    'drv_product_desc' => $row['product_desc'] ?? null,
                    'drv_qty_plan'     => $row['qty_plan']     ?? 0,
                    'drv_qty_sent'     => 0,
                    'drv_qty_confirm'  => 0,
                    'drv_dntype_code'  => $row['dntype_code']  ?? null,
                    'drv_note'         => $row['note']         ?? null,
                    'rec_areacode'     => $areaCode,
                    'rec_comcode'      => $comCode,
                    'rec_usercreated'  => $issuerLogin,
                    'rec_userupdated'  => $issuerLogin,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
            if (!empty($itemsData)) {
                SpkItem::insert($itemsData);
            }

            return $spk->load([
                'driver', 'fromLonglat', 'destLonglat', 'items',
                'meta.pool',
            ]);
        });
    }

    private function generateSpkCode(): string
    {
        do {
            $code = 'SPK-' . now()->format('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (Spk::query()->where('drv_spk_code', $code)->exists());

        return $code;
    }

    private function generateQrToken(): string
    {
        do {
            $token = (string) Str::ulid();
        } while (SpkMeta::query()->where('drv_qr_token', $token)->exists());

        return $token;
    }

    private function generateManualCode(): string
    {
        // 8 char alphanumeric uppercase (tanpa karakter ambigu: 0/O/1/I).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (SpkMeta::query()->where('drv_manual_code', $code)->exists());

        return $code;
    }
}
