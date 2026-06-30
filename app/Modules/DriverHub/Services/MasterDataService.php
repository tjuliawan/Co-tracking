<?php

namespace App\Modules\DriverHub\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only master data service.
 *
 * Membaca dari koneksi `rcm` (RCM_HGS_DUMMY):
 *   - ms_company
 *   - ms_cabang
 *   - ms_driver
 *
 * STRICT READ-ONLY: tidak boleh menulis, insert, update, delete pada
 * koneksi `rcm`. Hanya SELECT.
 */
class MasterDataService
{
    /**
     * Daftar perusahaan aktif.
     *
     * @return Collection<int,object>
     */
    public function listCompanies(): Collection
    {
        return DB::connection('rcm')
            ->table('ms_company')
            ->where('rec_status', 1)
            ->orderBy('company_code')
            ->get();
    }

    /**
     * Daftar cabang aktif (opsional filter comcode).
     *
     * @return Collection<int,object>
     */
    public function listCabang(?string $comcode = null): Collection
    {
        $q = DB::connection('rcm')
            ->table('ms_cabang')
            ->where('rec_status', 1);

        if ($comcode !== null && $comcode !== '') {
            $q->where('rec_comcode', $comcode);
        }

        return $q->orderBy('cab_code')->get();
    }

    /**
     * Daftar driver aktif (rec_status = 1). Filter opsional:
     *   - search   : LIKE pada Drv_Id / Drv_FistName / Drv_LastName
     *   - comcode  : rec_comcode
     *   - areacode : rec_areacode
     *   - limit    : default 100
     *
     * @param array<string,mixed> $filter
     * @return Collection<int,object>
     */
    public function listDrivers(array $filter = []): Collection
    {
        $q = DB::connection('rcm')
            ->table('ms_driver')
            ->where('rec_status', 1);

        if (! empty($filter['search'])) {
            $s = '%' . $filter['search'] . '%';
            $q->where(function ($w) use ($s) {
                $w->where('Drv_Id', 'like', $s)
                  ->orWhere('Drv_FistName', 'like', $s)
                  ->orWhere('Drv_LastName', 'like', $s);
            });
        }
        if (! empty($filter['comcode'])) {
            $q->where('rec_comcode', $filter['comcode']);
        }
        if (! empty($filter['areacode'])) {
            $q->where('rec_areacode', $filter['areacode']);
        }

        $limit = (int) ($filter['limit'] ?? 100);
        return $q->orderBy('Drv_Id')->limit($limit)->get();
    }

    /**
     * Lookup satu driver berdasarkan Drv_Id (exact match, rec_status=1).
     */
    public function findDriver(string $drvId): ?object
    {
        return DB::connection('rcm')
            ->table('ms_driver')
            ->where('Drv_Id', $drvId)
            ->where('rec_status', 1)
            ->first();
    }
}
