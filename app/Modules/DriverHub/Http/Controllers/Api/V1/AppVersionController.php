<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Models\AppVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * In-app update check untuk Android driver.
 * Android membandingkan drv_version_code dengan BuildConfig.VERSION_CODE
 * terpasang; kalau lebih tinggi, tawarkan download + install APK baru.
 */
class AppVersionController extends Controller
{
    /**
     * GET /api/v1/driver-hub/app-version
     * Public — dicek di splash screen, sebelum driver login.
     */
    public function latest(): JsonResponse
    {
        $version = AppVersion::latest();

        if (! $version) {
            return response()->json([
                'success' => true,
                'data'    => null,
                'message' => 'Belum ada rilis APK terdaftar.',
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'version_code'   => $version->drv_version_code,
                'version_name'   => $version->drv_version_name,
                'apk_url'        => $version->apkUrl(),
                'release_notes'  => $version->drv_release_notes,
                'force_update'   => (bool) $version->drv_force_update,
            ],
        ]);
    }
}
