<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Models\Branch;
use App\Modules\DriverHub\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class LookupController extends Controller
{
    /**
     * GET /api/v1/driver-hub/companies
     */
    public function companies(): JsonResponse
    {
        $rows = Company::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'success' => true,
            'data'    => $rows,
            'message' => null,
            'errors'  => null,
        ]);
    }

    /**
     * GET /api/v1/driver-hub/companies/{company}/branches
     */
    public function branches(int $company): JsonResponse
    {
        $rows = Branch::query()
            ->where('company_id', $company)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'city']);

        return response()->json([
            'success' => true,
            'data'    => $rows,
            'message' => null,
            'errors'  => null,
        ]);
    }
}
