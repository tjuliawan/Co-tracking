<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Lookup company & branch untuk dropdown login.
 * Sumber data: ms_company dan ms_cabang (tabel legacy).
 *   - ms_company.rec_status / ms_cabang.rec_status = '1' artinya aktif.
 *   - ms_cabang.cab_compcode = ms_company.company_code (string).
 */
class LookupController extends Controller
{
    /**
     * GET /api/v1/driver-hub/companies
     */
    public function companies(): JsonResponse
    {
        $rows = DB::table('ms_company')
            ->where('rec_status', '1')
            ->orderBy('company_desc')
            ->get(['company_code', 'company_desc']);

        $data = $rows->map(fn ($r) => [
            'company_code' => $r->company_code,
            'company_desc' => $r->company_desc,
        ])->values();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'message' => null,
            'errors'  => null,
        ]);
    }

    /**
     * GET /api/v1/driver-hub/branches?company_code=PT.+HGS
     *
     * company_code = ms_company.company_code (string).
     */
    public function branches(\Illuminate\Http\Request $request): JsonResponse
    {
        $companyCode = (string) $request->query('company_code', '');
        if ($companyCode === '') {
            return response()->json([
                'success' => false,
                'data'    => null,
                'message' => 'Query parameter company_code wajib diisi.',
                'errors'  => ['company_code' => ['Wajib diisi.']],
            ], 422);
        }

        $rows = DB::table('ms_cabang')
            ->where('rec_status', '1')
            ->where('cab_compcode', $companyCode)
            ->orderBy('cab_desc')
            ->get(['cab_code', 'cab_desc', 'cab_compcode', 'cab_add_city']);

        $data = $rows->map(fn ($r) => [
            'cab_code'     => $r->cab_code,
            'cab_desc'     => $r->cab_desc,
            'cab_compcode' => $r->cab_compcode,
            'cab_add_city' => trim((string) $r->cab_add_city),
        ])->values();

        return response()->json([
            'success' => true,
            'data'    => $data,
            'message' => null,
            'errors'  => null,
        ]);
    }
}
