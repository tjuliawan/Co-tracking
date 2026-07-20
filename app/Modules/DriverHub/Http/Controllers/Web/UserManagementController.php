<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\AuditLog;
use App\Modules\DriverHub\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $q        = trim((string) $request->query('q', ''));
        $status   = (string) $request->query('status', '');
        $role     = (string) $request->query('role', '');
        $sort     = (string) $request->query('sort', 'newest'); // default to newest

        $query = User::query()
            ->whereIn('usr_rolecode', ['dispatcher', 'admin', 'spv', 'pending']);

        // Aplikasikan sorting
        if ($sort === 'newest') {
            $query->orderByDesc('rec_datecreated');
        } else {
            $query->orderBy('usr_loginname');
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('usr_loginname', 'like', "%{$q}%")
                  ->orWhere('usr_fullname', 'like', "%{$q}%")
                  ->orWhere('usr_loginemail', 'like', "%{$q}%");
            });
        }

        if ($status === 'active') {
            $query->where('rec_status', 1);
        } elseif ($status === 'inactive') {
            $query->where('rec_status', 0);
        }

        if ($role !== '') {
            $query->where('usr_rolecode', $role);
        }

        $users = $query->paginate(10)->withQueryString();

        return view('driver_hub::dispatcher.users.index', [
            'users'  => $users,
            'q'      => $q,
            'status' => $status,
            'role'   => $role,
            'sort'   => $sort,
        ]);
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse
    {
        $user = User::query()
            ->whereIn('usr_rolecode', ['dispatcher', 'admin', 'spv', 'pending'])
            ->findOrFail($id);

        $me = $request->user();

        // Jangan izinkan mengubah status diri sendiri untuk menghindari terkunci
        if ($user->id === $me->id) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->usr_rolecode === $me->usr_rolecode) {
            return redirect()->back()->with('error', 'Tidak dapat mengubah status akun dengan role yang sama.');
        }

        if ($user->usr_rolecode === 'pending' && $user->rec_status == 0) {
            return redirect()->back()->with('error', 'Silakan pilih role untuk akun ini terlebih dahulu sebelum melakukan approval (mengaktifkan akun).');
        }

        if ($me->isSpv() && in_array($user->usr_rolecode, ['spv', 'admin', 'super_admin'])) {
            return redirect()->back()->with('error', 'SPV tidak memiliki hak untuk mengubah status akun setingkat atau di atasnya.');
        }

        $newStatus = $user->rec_status ? 0 : 1;
        $updateData = ['rec_status' => $newStatus];
        if ($newStatus === 0) {
            $updateData['auth_token'] = null;
        }
        $user->forceFill($updateData)->save();

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan (pending)';
        return redirect()->back()->with('success', "Akun {$user->usr_loginname} berhasil {$statusText}.");
    }

    public function changeRole(Request $request, int $id): RedirectResponse
    {
        $targetUser = User::findOrFail($id);
        $me = $request->user();

        $validated = $request->validate([
            'usr_rolecode' => 'required|in:driver,dispatcher,spv,admin,super_admin',
        ]);

        $newRole = $validated['usr_rolecode'];

        // Logic check
        if ($targetUser->usr_rolecode === $me->usr_rolecode) {
            return redirect()->back()->with('error', 'Tidak dapat mengubah role akun dengan role yang sama.');
        }

        if ($me->isSpv()) {
            if (!in_array($newRole, ['driver', 'dispatcher'])) {
                return redirect()->back()->with('error', 'SPV hanya dapat mengubah role menjadi Driver atau Dispatcher.');
            }
            if ($targetUser->isAdmin()) {
                return redirect()->back()->with('error', 'SPV tidak dapat mengubah role Admin.');
            }
        } elseif (!$me->isAdmin()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses.');
        }

        if ($targetUser->id === $me->id) {
            return redirect()->back()->with('error', 'Tidak dapat mengubah role diri sendiri.');
        }

        $targetUser->usr_rolecode = $newRole;
        $targetUser->save();

        return redirect()->back()->with('success', "Role {$targetUser->usr_loginname} berhasil diubah menjadi {$newRole}.");
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $targetUser = User::findOrFail($id);
        $me = $request->user();

        $validated = $request->validate([
            'new_password' => 'required|string|min:8',
        ]);

        // Logic check:
        if ($targetUser->usr_rolecode === $me->usr_rolecode) {
            return redirect()->back()->with('error', 'Tidak dapat mereset password akun dengan role yang sama.');
        }
        
        // Admin bisa ubah semuanya.
        // SPV bisa ubah dispatcher (dan driver, tapi driver diurus di DriverManagement).
        // SPV tidak bisa ubah SPV atau Admin.
        if ($me->isSpv()) {
            if (in_array($targetUser->usr_rolecode, ['spv', 'admin', 'super_admin'])) {
                return redirect()->back()->with('error', 'SPV tidak memiliki hak untuk mengubah password akun setingkat atau di atasnya.');
            }
        } elseif (!$me->isAdmin()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses untuk mereset password.');
        }

        $targetUser->password_hash = \Illuminate\Support\Facades\Hash::make($validated['new_password']);
        $targetUser->auth_token = null; // force logout their current session
        $targetUser->save();

        AuditLog::log('reset_password_admin', $targetUser, null, ['done_by' => $me->usr_loginname]);

        return redirect()->back()->with('success', "Password {$targetUser->usr_loginname} berhasil di-reset. Sesi perangkatnya telah diputus.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = User::query()
            ->whereIn('usr_rolecode', ['dispatcher', 'admin', 'spv', 'pending'])
            ->findOrFail($id);

        $me = $request->user();

        // Hanya boleh hapus jika statusnya pending DAN rec_status = 0
        if ($user->usr_rolecode !== 'pending' || $user->rec_status != 0) {
            return redirect()->back()->with('error', 'Hanya akun berstatus PENDING (Belum Aktif) yang dapat dihapus/ditolak.');
        }

        // Hapus akun dari database
        $user->delete();

        return redirect()->back()->with('success', "Akun pendaftar {$user->usr_loginname} telah ditolak dan dihapus permanen.");
    }
}
