<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Route;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkItem;
use App\Modules\DriverHub\Models\SpkMeta;
use App\Modules\DriverHub\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Import 1 SPK dari RCM_HGS_DUMMY.tr_kp_order_DN ke drv_tr_spk.
 *
 * Strategi:
 *  - Source SPK fetched via RcmSpkBrowserService (READ-ONLY).
 *  - Driver dipetakan dari `drvhub_users.rcm_drv_id`
 *    == `RCM.ms_driver.Drv_Id` == `kporderdn_Driver_code`.
 *    Dispatcher boleh override via `driver_id`.
 *    Drv_Id RCM di-snapshot ke `drv_tr_spk_h.drv_rcm_drv_id`.
 *  - Route dipetakan dari `drv_ms_route.route_vhcl_code`
 *    == `kporderdn_route_vhcl_code`. Kalau tidak ada → drv_route_vhcl_code
 *    = NULL (legacy mode pakai from_code/dest_code).
 *  - from_code & dest_code wajib di-input dispatcher (atau auto-isi
 *    dari point_2 / point_3 jika route ada).
 *  - Pool wajib dari dispatcher (drv_codedesc = POOL).
 *  - Idempotent: kalau drv_spk_code sudah ada → throw error.
 */
class ImportSpkFromRcmService
{
    public const DEFAULT_TTL_HOURS = 8;

    public function __construct(private readonly RcmSpkBrowserService $rcm)
    {
    }

    /**
     * @param  array{
     *   kporderdn_spk:string,
     *   pool_dest_code:string,
     *   from_dest_code?:?string,
     *   dest_code?:?string,
     *   driver_id?:?int,
     *   allow_reassign?:bool,
     *   expires_at?:?string,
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
        $rcmRow = $this->rcm->find($data['kporderdn_spk']);
        if (! $rcmRow) {
            throw ValidationException::withMessages([
                'kporderdn_spk' => 'SPK tidak ditemukan / nonaktif di RCM.',
            ]);
        }

        [$driver, $drvNoRek] = $this->resolveDriver($data, $rcmRow);
        $pool   = $this->assertPool($data['pool_dest_code']);
        $route  = $this->resolveRoute($rcmRow);

        // Resolve from/dest. Prefer explicit; fallback ke route point.
        // Rute dinamis: tipe codedesc TIDAK dipaksa — PABRIK/DEPO/TUJUAN semua valid.
        // dest boleh null (water tanker tanpa titik bongkar formal, atau rute kembali ke asal).
        $fromCode = !empty($data['from_dest_code']) ? $data['from_dest_code'] : $this->pointDestCode($route, 2);
        $destCode = !empty($data['dest_code'])      ? $data['dest_code']      : $this->pointDestCode($route, 3);

        $from = $this->resolveLonglat($fromCode, 'from_dest_code', 'Titik asal');
        $dest = $this->resolveLonglat($destCode, 'dest_code',      'Titik tujuan');

        if ($from && $dest && $from->drv_code_longlat === $dest->drv_code_longlat) {
            throw ValidationException::withMessages([
                'dest_code' => 'Titik tujuan tidak boleh sama dengan titik asal.',
            ]);
        }

        // Areacode/comcode SPK ini harus dari RCM (SPK memang milik cabang X
        // di RCM), BUKAN dari driver — driver bisa saja belum di-set
        // rec_areacode-nya sendiri, atau seorang driver dipakai lintas
        // cabang. Dulu pakai $driver->rec_areacode, akibatnya SPK ke-simpan
        // dengan areacode kosong/salah dan hilang dari dashboard yang
        // di-filter per areacode.
        $areaCode    = ! empty($rcmRow->rec_areacode) ? (string) $rcmRow->rec_areacode : (string) $driver->rec_areacode;
        $comCode     = ! empty($rcmRow->rec_comcode)  ? (string) $rcmRow->rec_comcode  : (string) $driver->rec_comcode;
        $issuerLogin = $data['issuer_loginname'] ?? 'system';

        $expiresAt = isset($data['expires_at'])
            ? Carbon::parse($data['expires_at'])
            : now()->addHours(self::DEFAULT_TTL_HOURS);

        $spkDate = $rcmRow->kporderdn_codate ?? null;
        $dnDate  = ($rcmRow->kporderdn_DN_date ?? null) && ! str_starts_with((string) $rcmRow->kporderdn_DN_date, '1900-')
            ? $rcmRow->kporderdn_DN_date
            : null;

        try {
            $spk = DB::transaction(function () use ($data, $driver, $pool, $from, $dest, $route, $rcmRow, $areaCode, $comCode, $issuerLogin, $expiresAt, $spkDate, $dnDate, $drvNoRek) {
                // Duplicate guard di dalam transaction agar race condition antar request
                // yang lolos cek di luar tetap aman: yang kalah INSERT akan kena
                // unique constraint dan ditangkap QueryException di bawah.
                if (Spk::query()->where('drv_spk_code', $rcmRow->kporderdn_spk)->exists()) {
                    throw ValidationException::withMessages([
                        'kporderdn_spk' => 'SPK ' . $rcmRow->kporderdn_spk . ' sudah pernah di-import.',
                    ]);
                }

            $spk = Spk::create(array_merge([
                'drv_spk_code'        => $rcmRow->kporderdn_spk,
                'drv_co_code'         => $rcmRow->kporderdn_cocode ?? null,
                'drv_spk_date'        => $spkDate ? Carbon::parse($spkDate) : now(),
                'drv_date_start'      => null,
                'drv_date_end'        => null,
                'drv_driver_id'       => $driver->id,
                'drv_from_code'       => $from?->drv_code_longlat,
                'drv_dest_code'       => $dest?->drv_code_longlat,
                'drv_route_vhcl_code' => $route?->route_vhcl_code,
                'drv_km_start'        => null,
                'drv_km_end'          => null,
                'drv_bbm_qty'         => 0,
                'drv_bbm_value'       => 0,
                'drv_bbm_total'       => 0,
                'drv_status'          => Spk::STATUS_ISSUED,
                'drv_note'            => $data['note'] ?? ($rcmRow->kporderdn_Order_note ?: null),
                'rec_areacode'        => $areaCode,
                'rec_comcode'         => $comCode,
                'rec_usercreated'     => $issuerLogin,
                'rec_userupdated'     => $issuerLogin,
                'rec_status'          => 1,
                'drv_wajib_bbm'       => (bool) ($data['wajib_bbm'] ?? false),
                'drv_nomor_rekening'  => $drvNoRek,
            ], $this->buildRcmSnapshot($rcmRow, $driver, $dnDate)));

            SpkMeta::create([
                'drv_spk_code'              => $spk->drv_spk_code,
                'drv_qr_token'              => $this->generateQrToken(),
                'drv_manual_code'           => $this->generateManualCode(),
                'drv_expires_at'            => $expiresAt,
                'drv_allow_reassign'        => (bool) ($data['allow_reassign'] ?? false),
                'drv_pool_dest_code'        => $pool->drv_code_longlat,
                'drv_suggested_driver_id'   => $driver->id,
                'drv_suggested_vehicle_code'=> $rcmRow->kporderdn_vhcodeplan !== '' ? $rcmRow->kporderdn_vhcodeplan : null,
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
                    'route.point1', 'route.point2', 'route.point3',
                ]);
            });
        } catch (QueryException $e) {
            // SQLSTATE 23000 = unique constraint violation (SQL Server error 2627).
            // Terjadi bila dua request concurrent lolos cek EXISTS dan salah satu
            // kalah INSERT — tangkap dan sajikan sebagai pesan user-friendly.
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'kporderdn_spk' => 'SPK ' . ($rcmRow->kporderdn_spk ?? '') . ' sudah pernah di-import (concurrent request).',
                ]);
            }
            throw $e;
        }

        // Tandai SPK di RCM sebagai "sedang diproses CO Tracking" (status_co_tracking = 0).
        // NULL = tidak pernah masuk CO Tracking (data lama); 0 = in-progress; 1 = selesai.
        // Fire-and-forget — jika RCM down, import tetap sukses; resync via Artisan command.
        try {
            DB::connection('rcm')
                ->table('tr_kp_order_DN')
                ->where('kporderdn_spk', $rcmRow->kporderdn_spk)
                ->update(['status_co_tracking' => 0]);
        } catch (\Throwable $e) {
            Log::warning(
                "[ImportSpkFromRcmService] Gagal set status_co_tracking=0 " .
                "untuk SPK {$rcmRow->kporderdn_spk}: " . $e->getMessage()
            );
        }

        return $spk;
    }

    /**
     * @return array{0: User, 1: string|null}  [$driver, $noRek]
     */
    private function resolveDriver(array $data, object $rcmRow): array
    {
        $driver = null;
        $noRek  = null;

        if (! empty($data['driver_id'])) {
            $driver = User::query()->find($data['driver_id']);
            if (! $driver) {
                throw ValidationException::withMessages([
                    'driver_id' => 'Driver tidak ditemukan.',
                ]);
            }
            // Ambil rekening dari RCM berdasarkan rcm_drv_id yang tersimpan di lokal.
            $noRek = $this->fetchRcmNoRek(trim((string) ($driver->rcm_drv_id ?? '')));
        } else {
            $rcmDriver = trim((string) ($rcmRow->kporderdn_Driver_code ?? ''));
            if ($rcmDriver === '') {
                throw ValidationException::withMessages([
                    'driver_id' => 'RCM tidak mencantumkan driver — pilih driver manual.',
                ]);
            }
            // first() sekaligus verifikasi keberadaan dan ambil drv_no_rek.
            $rcmDrvRow = DB::connection('rcm')->table('ms_driver')
                ->where('Drv_Id', $rcmDriver)
                ->where('rec_status', 1)
                ->first(['Drv_Id', 'drv_no_rek']);
            if (! $rcmDrvRow) {
                throw ValidationException::withMessages([
                    'driver_id' => 'Driver RCM "' . $rcmDriver . '" tidak ditemukan / nonaktif di RCM.ms_driver.',
                ]);
            }
            $noRek = $this->emptyToNull($rcmDrvRow->drv_no_rek ?? null);

            $driver = User::query()
                ->where('rcm_drv_id', $rcmDriver)
                ->where('usr_rolecode', 'driver')
                ->first();
            if (! $driver) {
                throw ValidationException::withMessages([
                    'driver_id' => 'Driver RCM "' . $rcmDriver . '" belum ter-mapping di drvhub_users.rcm_drv_id — pilih driver manual.',
                ]);
            }
        }

        if ($driver->usr_rolecode !== 'driver' || ! $driver->isActive()) {
            throw ValidationException::withMessages([
                'driver_id' => 'User bukan driver aktif.',
            ]);
        }

        return [$driver, $noRek];
    }

    /**
     * Lookup drv_no_rek dari RCM.ms_driver berdasarkan Drv_Id — satu-satunya
     * sumber kebenaran nomor rekening driver. Tidak ada cache lokal.
     */
    private function fetchRcmNoRek(string $rcmDrvId): ?string
    {
        if ($rcmDrvId === '') {
            return null;
        }
        return $this->emptyToNull(
            DB::connection('rcm')->table('ms_driver')
                ->where('Drv_Id', $rcmDrvId)
                ->value('drv_no_rek')
        );
    }

    private function assertPool(string $poolDestCode): Longlat
    {
        $pool = Longlat::query()->where('drv_code_longlat', $poolDestCode)->first();
        if (! $pool) {
            throw ValidationException::withMessages([
                'pool_dest_code' => 'Titik scan awal/akhir tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        if (empty($pool->drv_latitude) || empty($pool->drv_longitude)) {
            throw ValidationException::withMessages([
                'pool_dest_code' => 'Titik "' . $pool->drv_name . '" belum memiliki koordinat GPS.',
            ]);
        }
        return $pool;
    }

    /**
     * Cari longlat tanpa membatasi codedesc. Kembalikan null jika code kosong.
     * Dipakai untuk rute dinamis: PABRIK, DEPO, TUJUAN, semua diterima.
     */
    private function resolveLonglat(?string $code, string $field, string $label): ?Longlat
    {
        if (empty($code)) {
            return null;
        }
        $point = Longlat::query()->where('drv_code_longlat', $code)->first();
        if (! $point) {
            throw ValidationException::withMessages([
                $field => $label . ' "' . $code . '" tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        return $point;
    }

    /** @deprecated Dipertahankan untuk kompatibilitas; rute baru pakai resolveLonglat(). */
    private function assertLonglat(?string $code, string $expectedKind, string $field, string $label): Longlat
    {
        if (! $code) {
            throw ValidationException::withMessages([
                $field => $label . ' wajib diisi (atau route tidak menyediakan titik tersebut).',
            ]);
        }
        $point = Longlat::query()->where('drv_code_longlat', $code)->first();
        if (! $point) {
            throw ValidationException::withMessages([
                $field => $label . ' tidak ditemukan di drv_tr_longlat.',
            ]);
        }
        if (strtoupper((string) $point->drv_codedesc) !== $expectedKind) {
            throw ValidationException::withMessages([
                $field => $label . ' harus ber-codedesc ' . $expectedKind . '.',
            ]);
        }
        return $point;
    }

    private function resolveRoute(object $rcmRow): ?Route
    {
        $code = trim((string) ($rcmRow->kporderdn_route_vhcl_code ?? ''));
        if ($code === '') {
            return null;
        }
        return Route::query()->where('route_vhcl_code', $code)->first();
    }

    /** Map route's point_N → longlat code (drv_tr_longlat.drv_code_longlat). */
    private function pointDestCode(?Route $route, int $n): ?string
    {
        if (! $route) {
            return null;
        }
        $col = 'ms_point_' . $n;
        return $route->{$col} ?? null;
    }

    /**
     * Build snapshot array of RCM-side fields. Dipakai oleh execute()
     * (saat import baru) DAN refresh() (saat dispatcher re-sync).
     *
     * Field-field local-actual (drv_km_*, drv_bbm_*, drv_date_start/end,
     * drv_status, drv_note, drv_driver_id) TIDAK termasuk supaya refresh
     * tidak menimpa data yang sudah di-isi driver.
     *
     * @return array<string,mixed>
     */
    private function buildRcmSnapshot(object $rcmRow, ?User $driver = null, ?string $dnDate = null): array
    {
        $dnCode = trim((string) ($rcmRow->kporderdn_DN_final_code ?? ''));
        $rcmDrv = trim((string) ($rcmRow->kporderdn_Driver_code ?? ''));
        $dnDate = $dnDate ?? (
            ($rcmRow->kporderdn_DN_date ?? null) && ! str_starts_with((string) $rcmRow->kporderdn_DN_date, '1900-')
                ? $rcmRow->kporderdn_DN_date : null
        );

        return [
            'drv_co_code'          => $rcmRow->kporderdn_cocode ?? null,
            'drv_tr_dn_finalcode'  => $dnCode !== '' ? $dnCode : null,
            'drv_dn_date'          => $dnDate ? Carbon::parse($dnDate) : null,
            'drv_rcm_drv_id'       => $rcmDrv !== '' ? $rcmDrv : ($driver?->rcm_drv_id),
            'drv_helper_code'     => $this->emptyToNull($rcmRow->kporderdn_Helper_code ?? null),
            'drv_vehicle_code'    => $this->emptyToNull($rcmRow->kporderdn_vhcodeplan ?? null),
            'drv_typetruck'       => $this->emptyToNull($rcmRow->kporderdn_typetruck ?? null),
            'drv_subtypetruck'    => $this->emptyToNull($rcmRow->kporderdn_subtypetruck ?? null),
            'drv_tankerno'        => $this->emptyToNull($rcmRow->kporderdn_tankerno ?? null),
            'drv_segelisi'        => $this->emptyToNull($rcmRow->kporderdn_segelisi ?? null),
            'drv_segelkosong'     => $this->emptyToNull($rcmRow->kporderdn_segelkosong ?? null),
            'drv_uj_code'         => $this->emptyToNull($rcmRow->kporderdn_Uang_jalan_code ?? null),
            'drv_uj_value'        => (float) ($rcmRow->kporderdn_Uang_jalan_value ?? 0),
            'drv_uj_status'       => $this->emptyToNull($rcmRow->kporderdn_Uang_jalan_status ?? null),
            'drv_total_distance'  => (float) ($rcmRow->kporderdn_total_distance ?? 0),
            'drv_dn_product_qty'  => (float) ($rcmRow->kporderdn_DN_product_qty ?? 0),
            'drv_rcm_status'      => $this->emptyToNull($rcmRow->kporderdn_KP_order_status ?? null),
            'drv_rcm_synced_at'   => now(),
            'drv_win'             => $this->emptyToNull($rcmRow->kporderdn_win ?? null),
        ];
    }

    private function emptyToNull(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim($v);
        return $v === '' ? null : $v;
    }

    /**
     * Re-sync field snapshot RCM ke SPK lokal yang sudah pernah di-import.
     * Tidak mengubah drv_status, drv_driver_id, drv_km_*, drv_bbm_*
     * (data lokal/aktual). Hanya update field RCM-snapshot.
     *
     * Aman dipanggil berkali-kali (idempotent).
     */
    public function refresh(string $spkCode, ?string $actorLogin = null): Spk
    {
        $spk = Spk::query()->where('drv_spk_code', $spkCode)->first();
        if (! $spk) {
            throw ValidationException::withMessages([
                'drv_spk_code' => 'SPK lokal tidak ditemukan.',
            ]);
        }

        $rcmRow = $this->rcm->find($spkCode);
        if (! $rcmRow) {
            throw ValidationException::withMessages([
                'drv_spk_code' => 'SPK ' . $spkCode . ' tidak ada / nonaktif di RCM.',
            ]);
        }

        $snapshot = $this->buildRcmSnapshot($rcmRow, $spk->driver);
        $snapshot['rec_userupdated'] = $actorLogin ?? 'system';

        $spk->fill($snapshot)->save();

        return $spk->fresh([
            'driver', 'fromLonglat', 'destLonglat', 'items',
            'meta.pool', 'route.point1', 'route.point2', 'route.point3',
        ]);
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
