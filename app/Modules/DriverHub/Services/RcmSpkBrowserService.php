<?php

namespace App\Modules\DriverHub\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

/**
 * Browser SPK dari RCM_HGS_DUMMY.tr_kp_order_DN.
 *
 * READ-ONLY: TIDAK BOLEH melakukan INSERT/UPDATE/DELETE pada koneksi `rcm`.
 *
 * Service hanya mengekspos data SPK yang relevan untuk dispatcher
 * meng-import-nya ke `drv_tr_spk`. Tabel sumber sangat lebar; service
 * memilih kolom yang dipakai saja.
 */
class RcmSpkBrowserService
{
    /**
     * @param  array{
     *   q?:?string,       // search di kporderdn_spk / cocode / driver / kendaraan
     *   areacode?:?string,
     *   driver?:?string,
     *   date?:?string,    // filter 1 hari (YYYY-MM-DD) berdasarkan kporderdn_codate
     *   window?:?int,     // filter window (1–12) berdasarkan kporderdn_win
     * }  $filters
     */
    public function list(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $user = Auth::guard('drvhub_web')->user();
        if ($user && !$user->isAdmin() && !empty($user->rec_areacode)) {
            $filters['areacode'] = $user->rec_areacode;
        }

        $q = DB::connection('rcm')->table('tr_kp_order_DN')
            ->select([
                'kporderdn_spk',
                'kporderdn_cocode',
                'kporderdn_codate',
                'kporderdn_win',
                'kporderdn_DN_final_code',
                'kporderdn_date_start',
                'kporderdn_date_end',
                'kporderdn_route_vhcl_code',
                'kporderdn_Driver_code',
                'kporderdn_vhcodeplan',
                'kporderdn_typetruck',
                'kporderdn_fromcode',
                'kporderdn_KP_order_status',
                'kporderdn_Order_note',
                'rec_areacode',
                'rec_comcode',
                'rec_status',
                'rec_datecreated',
            ])
            ->where('rec_status', 1)
            ->where(function ($w) {
                $w->whereNull('kporderdn_DN_final_code')
                  ->orWhere('kporderdn_DN_final_code', '');
            })
            ->orderByDesc('rec_datecreated') // Terbaru di atas
            ->orderBy('kporderdn_win');      // Dalam tanggal yang sama, window kecil dulu

        if (! empty($filters['q'])) {
            $needle = '%' . trim($filters['q']) . '%';
            $q->where(function ($w) use ($needle) {
                $w->where('kporderdn_spk', 'like', $needle)
                    ->orWhere('kporderdn_cocode', 'like', $needle)
                    ->orWhere('kporderdn_Driver_code', 'like', $needle)
                    ->orWhere('kporderdn_vhcodeplan', 'like', $needle);
            });
        }

        if (! empty($filters['areacode'])) {
            $q->where('rec_areacode', $filters['areacode']);
        }
        if (! empty($filters['driver'])) {
            $q->where('kporderdn_Driver_code', $filters['driver']);
        }
        // Filter 1 hari: CONVERT(date, kporderdn_codate) = '2026-06-26'
        if (! empty($filters['date'])) {
            $q->whereRaw("CONVERT(date, kporderdn_codate) = ?", [$filters['date']]);
        }
        // Filter window — kporderdn_win adalah varchar dengan format zero-padded ('01'..'12').
        // Zero-pad input agar '1' → '01' dll; jangan cast ke int (ada nilai 'NONE').
        if (isset($filters['window']) && $filters['window'] !== '' && $filters['window'] !== null) {
            $win = str_pad(ltrim((string) $filters['window'], '0') ?: '0', 2, '0', STR_PAD_LEFT);
            $q->where('kporderdn_win', $win);
        }

        return $q->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar cabang dari ms_cabang untuk dropdown filter area dashboard.
     *
     * @return \Illuminate\Support\Collection<int, object>  kolom: cab_code, cab_desc
     */
    public function todayAreas(): \Illuminate\Support\Collection
    {
        return DB::connection('rcm')
            ->table('ms_cabang')
            ->select(['cab_code', 'cab_desc'])
            ->orderBy('cab_code')
            ->get();
    }

    /**
     * Daftar SPK RCM untuk panel dashboard "SPK Hari Ini" (terpaginasi, 10/halaman).
     * Urut berdasarkan window (1–12), lalu rec_datecreated terbaru.
     * Gunakan page name "today_page" agar tidak bentrok dengan paginator lain di halaman.
     *
     * @param  array{
     *   date?:?string,      // YYYY-MM-DD berdasarkan rec_datecreated (default: hari ini)
     *   areacode?:?string,  // filter rec_areacode (= cab_code di ms_cabang)
     *   trans_in?:bool,     // true = hanya kode yg ada tracking '01' tapi belum '02' (default true)
     * }  $filters
     */
    public function todayList(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $user = Auth::guard('drvhub_web')->user();
        if ($user && !$user->isAdmin() && !empty($user->rec_areacode)) {
            $filters['areacode'] = $user->rec_areacode;
        }

        $date = !empty($filters['date']) ? $filters['date'] : now()->format('Y-m-d');

        $q = DB::connection('rcm')
            ->table('tr_kp_order_DN')
            ->select([
                'kporderdn_spk',
                'kporderdn_cocode',
                'kporderdn_codate',
                'kporderdn_win',
                'kporderdn_Driver_code',
                'kporderdn_fromcode',
                'rec_areacode',
                'rec_comcode',
            ])
            ->where('rec_status', 1)
            ->whereRaw("CONVERT(date, rec_datecreated) = ?", [$date])
            ->orderBy('kporderdn_win')
            ->orderByDesc('rec_datecreated');

        if (!empty($filters['areacode'])) {
            $q->where('rec_areacode', $filters['areacode']);
        }

        if (!empty($filters['window'])) {
            $q->where('kporderdn_win', $filters['window']);
        }

        if (!empty($filters['co_type'])) {
            if ($filters['co_type'] === 'wt') {
                $q->where('kporderdn_cocode', 'like', 'WT-%');
            } elseif ($filters['co_type'] === 'reguler') {
                $q->where(function ($w) {
                    $w->where('kporderdn_cocode', 'not like', 'WT-%')
                      ->orWhereNull('kporderdn_cocode');
                });
            }
        }

        // Tampilkan hanya CO yang sudah Trans In ('01') tapi BELUM Trans Out ('02').
        if ($filters['trans_in'] ?? true) {
            $q->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('tr_kp_order_d_tracking')
                    ->whereColumn('okporderdn_cocode', 'tr_kp_order_DN.kporderdn_cocode')
                    ->where('okporderdn_tracking', '01');
            })
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('tr_kp_order_d_tracking')
                    ->whereColumn('okporderdn_cocode', 'tr_kp_order_DN.kporderdn_cocode')
                    ->where('okporderdn_tracking', '02');
            });
        }

        return $q->paginate($perPage, ['*'], 'today_page')->withQueryString();
    }

    /**
     * Ambil 1 SPK dari RCM, atau null kalau tidak ada.
     *
     * @return object|null
     */
    public function find(string $kporderdnSpk): ?object
    {
        return DB::connection('rcm')->table('tr_kp_order_DN')
            ->where('kporderdn_spk', $kporderdnSpk)
            ->where('rec_status', 1)
            ->first();
    }

    /**
     * Resolve daftar Drv_Id RCM ke nama lengkap (Drv_FistName + Drv_LastName).
     *
     * Dipakai UI dispatcher (browse / import RCM) supaya kolom Driver tampil
     * sebagai nama driver, bukan kode `kporderdn_Driver_code` yang seringkali
     * hanyalah kode area aneh seperti `01-02-0200`.
     *
     * @param  array<int, string|null>  $drvIds
     * @return array<string, string>  Map Drv_Id => Nama
     */
    public function lookupDriverNames(array $drvIds): array
    {
        $clean = [];
        foreach ($drvIds as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $clean[$id] = true;
            }
        }
        if (empty($clean)) {
            return [];
        }

        $rows = DB::connection('rcm')->table('ms_driver')
            ->select(['Drv_Id', 'Drv_FistName', 'Drv_LastName'])
            ->whereIn('Drv_Id', array_keys($clean))
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $first = trim((string) ($r->Drv_FistName ?? ''));
            $last  = trim((string) ($r->Drv_LastName ?? ''));
            // Hindari duplikasi seperti "Asep Ari Asep Ari" / "Asep Ari Ari".
            if ($last === '' || strcasecmp($first, $last) === 0 || ($first !== '' && stripos($first, $last) !== false)) {
                $name = $first;
            } else {
                $name = trim($first . ' ' . $last);
            }
            $map[(string) $r->Drv_Id] = $name !== '' ? $name : (string) $r->Drv_Id;
        }
        return $map;
    }
}
