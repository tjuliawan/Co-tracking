<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\AuditLog;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Services\DriverProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Manajemen Driver — panel dispatcher untuk bantu driver yang lupa
 * username / password serta cek status akun.
 *
 * Wewenang:
 *   - List/lihat detail driver: dispatcher, admin, super_admin
 *   - Reset password & toggle aktif: dispatcher, admin, super_admin
 *
 * Catatan keamanan: reset password TIDAK mengirim password lewat
 * channel manapun; dispatcher membacakan langsung ke driver via telepon /
 * tatap muka. Driver dianjurkan mengganti password setelah login pertama.
 */
class DriverManagementController extends Controller
{
    public function index(Request $request): View
    {
        $q        = trim((string) $request->query('q', ''));
        $status   = (string) $request->query('status', '');
        $areaCode = (string) $request->query('area_code', '');

        $query = User::query()
            ->where('usr_rolecode', 'driver')
            ->orderBy('usr_loginname');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('usr_loginname', 'like', "%{$q}%")
                  ->orWhere('usr_fullname', 'like', "%{$q}%")
                  ->orWhere('rcm_drv_id', 'like', "%{$q}%")
                  ->orWhere('usr_loginemail', 'like', "%{$q}%");
            });
        }

        if ($status === 'active') {
            $query->where('rec_status', 1);
        } elseif ($status === 'inactive') {
            $query->where('rec_status', 0);
        }

        if ($areaCode !== '') {
            $query->where('rec_areacode', $areaCode);
        }

        $drivers = $query->paginate(10)->withQueryString();

        // Hitung jumlah SPK aktif per driver (issued/accepted/in_progress) untuk badge.
        $driverIds = $drivers->pluck('id')->all();
        $activeCounts = [];
        if (! empty($driverIds)) {
            $activeCounts = Spk::query()
                ->selectRaw('drv_driver_id, COUNT(*) AS c')
                ->whereIn('drv_driver_id', $driverIds)
                ->whereIn('drv_status', [
                    Spk::STATUS_ISSUED,
                    Spk::STATUS_ACCEPTED,
                    Spk::STATUS_IN_PROGRESS,
                ])
                ->groupBy('drv_driver_id')
                ->pluck('c', 'drv_driver_id')
                ->all();
        }

        $areas = User::query()
            ->where('usr_rolecode', 'driver')
            ->whereNotNull('rec_areacode')
            ->where('rec_areacode', '!=', '')
            ->select('rec_areacode', 'rec_comcode')
            ->distinct()
            ->orderBy('rec_areacode')
            ->get();

        return view('driver_hub::dispatcher.drivers.index', [
            'drivers'      => $drivers,
            'activeCounts' => $activeCounts,
            'areas'        => $areas,
            'q'            => $q,
            'status'       => $status,
            'areaCode'     => $areaCode,
        ]);
    }

    public function show(int $id): View
    {
        $driver = User::query()
            ->where('usr_rolecode', 'driver')
            ->findOrFail($id);

        // Snapshot RCM (read-only) bila ter-link.
        $rcmDriver = null;
        if (! empty($driver->rcm_drv_id)) {
            $rcmDriver = DB::connection('rcm')->table('ms_driver')
                ->where('Drv_Id', $driver->rcm_drv_id)
                ->first([
                    'Drv_Id', 'Drv_FistName', 'Drv_LastName',
                    'Drv_CellPhone', 'drv_no_rek',
                    'rec_status',
                ]);
        }

        $recentSpks = Spk::query()
            ->where('drv_driver_id', $driver->id)
            ->with(['fromLonglat', 'destLonglat'])
            ->orderByDesc('drv_spk_date')
            ->limit(10)
            ->get();

        $stats = [
            'total'       => Spk::query()->where('drv_driver_id', $driver->id)->count(),
            'in_progress' => Spk::query()->where('drv_driver_id', $driver->id)
                                ->whereIn('drv_status', [
                                    Spk::STATUS_ISSUED,
                                    Spk::STATUS_ACCEPTED,
                                    Spk::STATUS_IN_PROGRESS,
                                ])->count(),
            'closed'      => Spk::query()->where('drv_driver_id', $driver->id)
                                ->where('drv_status', Spk::STATUS_CLOSED)->count(),
        ];

        return view('driver_hub::dispatcher.drivers.show', [
            'driver'     => $driver,
            'rcmDriver'  => $rcmDriver,
            'recentSpks' => $recentSpks,
            'stats'      => $stats,
        ]);
    }

    /**
     * Update email dan username driver.
     *
     * Nomor rekening SENGAJA tidak ada di sini — tidak boleh diedit dari
     * sistem ini sama sekali (baik oleh driver maupun dispatcher). Nomor
     * rekening selalu dibaca langsung (live) dari RCM.ms_driver.drv_no_rek;
     * kalau kosong/salah, itu harus diperbaiki HRD langsung di RCM.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $driver = User::query()
            ->where('usr_rolecode', 'driver')
            ->findOrFail($id);

        $validated = $request->validate([
            'usr_loginname'  => 'required|string|max:50|unique:drv_users,usr_loginname,' . $driver->id,
            'usr_loginemail' => 'required|email|max:100|unique:drv_users,usr_loginemail,' . $driver->id,
        ], [
            'usr_loginname.unique' => 'Username tersebut sudah dipakai oleh driver lain.',
            'usr_loginemail.unique' => 'Email tersebut sudah terdaftar untuk akun lain.',
        ]);

        $oldValues = $driver->only(['usr_loginname', 'usr_loginemail']);

        $driver->usr_loginname  = $validated['usr_loginname'];
        $driver->usr_loginemail = $validated['usr_loginemail'];
        $driver->save();

        AuditLog::log('update_profile', $driver, $oldValues, $driver->only(['usr_loginname', 'usr_loginemail']));

        return redirect()
            ->route('driver-hub.web.drivers.show', $driver->id)
            ->with('success', 'Profil driver berhasil diperbarui.');
    }

    /**
     * Reset password driver ke password sementara standar.
     * Dispatcher membacakan password ini kepada driver via telepon.
     *
     * Catatan: kita tampilkan password baru di flash session sekali saja
     * agar dispatcher tidak perlu meng-copy dari log atau database.
     */
    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $driver = User::query()
            ->where('usr_rolecode', 'driver')
            ->findOrFail($id);

        $newPassword = trim((string) $request->input('new_password'));
        $tempPwd = $newPassword !== '' ? $newPassword : DriverProvisioningService::TEMP_PASSWORD;

        $driver->password_hash = Hash::make($tempPwd);
        // Invalidate token aktif: driver harus login ulang dengan password baru.
        $driver->auth_token = null;
        $driver->is_password_expired = true;
        $driver->save();

        AuditLog::log('reset_password', $driver, null, ['is_custom_password' => $newPassword !== '']);

        return redirect()
            ->route('driver-hub.web.drivers.show', $driver->id)
            ->with('success', 'Password driver "' . $driver->usr_loginname . '" berhasil direset.')
            ->with('reset_credentials', [
                'loginname'     => $driver->usr_loginname,
                'temp_password' => $tempPwd,
                'note'          => 'Bacakan password ini ke driver lewat telepon. Minta driver ganti password setelah login berhasil.',
            ]);
    }

    /**
     * Toggle aktif / nonaktif akun driver.
     * Driver nonaktif tidak bisa login lewat handheld.
     */
    public function toggleStatus(int $id): RedirectResponse
    {
        $driver = User::query()
            ->where('usr_rolecode', 'driver')
            ->findOrFail($id);

        $driver->rec_status = $driver->rec_status ? 0 : 1;
        // Bila dinonaktifkan, paksa logout dari handheld.
        if ((int) $driver->rec_status === 0) {
            $driver->auth_token = null;
        }
        $driver->save();

        $label = ((int) $driver->rec_status === 1) ? 'diaktifkan' : 'dinonaktifkan';

        AuditLog::log('toggle_status', $driver, null, ['new_status' => $driver->rec_status]);

        return redirect()
            ->route('driver-hub.web.drivers.show', $driver->id)
            ->with('success', 'Akun driver "' . $driver->usr_loginname . '" berhasil ' . $label . '.');
    }
}
