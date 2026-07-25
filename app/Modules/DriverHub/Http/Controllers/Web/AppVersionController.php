<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\AppVersion;
use App\Modules\DriverHub\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin — kelola rilis APK Android driver (in-app update).
 * Hanya admin/super_admin (upload APK adalah aksi sensitif — file executable).
 */
class AppVersionController extends Controller
{
    public function index(): View
    {
        $this->authorizeAdmin();

        $versions = AppVersion::query()->orderByDesc('drv_version_code')->paginate(10);

        return view('driver_hub::dispatcher.app_versions.index', compact('versions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'drv_version_code'   => ['required', 'integer', 'min:1', 'unique:drv_app_versions,drv_version_code'],
            'drv_version_name'   => ['required', 'string', 'max:20'],
            'drv_download_url'   => ['required', 'string', 'max:500', 'url', 'ends_with:.apk'],
            'drv_release_notes'  => ['nullable', 'string', 'max:2000'],
            'drv_force_update'   => ['nullable', 'boolean'],
        ], [
            'drv_version_code.unique'    => 'Version code ini sudah pernah diunggah.',
            'drv_download_url.url'       => 'Download URL harus link yang valid (https://...).',
            'drv_download_url.ends_with' => 'Download URL harus mengarah langsung ke file .apk.',
        ]);

        $version = AppVersion::create([
            'drv_version_code'  => $data['drv_version_code'],
            'drv_version_name'  => $data['drv_version_name'],
            'drv_download_url'  => $data['drv_download_url'],
            'drv_release_notes' => $data['drv_release_notes'] ?? null,
            'drv_force_update'  => $request->boolean('drv_force_update'),
            'rec_usercreated'   => Auth::guard('drvhub_web')->user()->usr_loginname,
        ]);

        AuditLog::log('upload_app_version', $version, null, [
            'drv_version_code' => $version->drv_version_code,
            'drv_version_name' => $version->drv_version_name,
            'drv_force_update' => $version->drv_force_update,
        ]);

        return redirect()
            ->route('driver-hub.web.app-versions.index')
            ->with('success', "Versi {$version->drv_version_name} ({$version->drv_version_code}) berhasil diunggah.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorizeAdmin();

        $version = AppVersion::findOrFail($id);

        AuditLog::log('delete_app_version', $version, [
            'drv_version_code' => $version->drv_version_code,
        ], null);
        $version->delete();

        return redirect()
            ->route('driver-hub.web.app-versions.index')
            ->with('success', 'Rilis APK dihapus.');
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::guard('drvhub_web')->user();
        if (! $user || ! $user->isAdmin()) {
            throw ValidationException::withMessages([
                'auth' => 'Hanya admin/super admin yang boleh mengelola rilis APK.',
            ])->status(403);
        }
    }
}
