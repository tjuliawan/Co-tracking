<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Auth panel web Driver_Hub.
 *
 * Hanya role dispatcher, admin, super_admin yang boleh login di sini.
 * Driver login lewat handheld (API V1 AuthController).
 *
 * Flow login:
 *   1. Pilih Company (ms_company)         → hanya untuk validasi, tidak disimpan.
 *   2. Pilih Cabang (ms_cabang)           → cab_code disimpan ke rec_areacode,
 *                                            cab_desc disimpan ke rec_comcode.
 *   3. Isi Username + Password.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('drvhub_web')->check()) {
            return redirect()->route('driver-hub.web.dashboard');
        }

        $companies = DB::connection('rcm')->table('ms_company')
            ->where('rec_status', '1')
            ->orderBy('company_desc')
            ->get(['company_code', 'company_desc']);

        $branches = DB::connection('rcm')->table('ms_cabang')
            ->where('rec_status', '1')
            ->orderBy('cab_desc')
            ->get(['cab_code', 'cab_desc', 'cab_compcode']);

        return view('driver_hub::auth.login', [
            'companies' => $companies,
            'branches'  => $branches,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_code'  => ['required', 'string', 'max:50'],
            'rec_areacode'  => ['required', 'string', 'max:50'],
            'usr_loginname' => ['required', 'string', 'max:60'],
            'password'      => ['required', 'string'],
        ], [], [
            'company_code'  => 'Company',
            'rec_areacode'  => 'Cabang',
            'usr_loginname' => 'Username',
        ]);

        // Validasi Company aktif (tidak disimpan — hanya validasi).
        $company = DB::connection('rcm')->table('ms_company')
            ->where('company_code', $data['company_code'])
            ->where('rec_status', '1')
            ->first(['company_code']);

        if (! $company) {
            throw ValidationException::withMessages([
                'company_code' => 'Company tidak ditemukan atau tidak aktif.',
            ]);
        }

        // Validasi Cabang aktif & milik Company yang dipilih.
        $cabang = DB::connection('rcm')->table('ms_cabang')
            ->where('cab_code', $data['rec_areacode'])
            ->where('cab_compcode', $data['company_code'])
            ->where('rec_status', '1')
            ->first(['cab_code', 'cab_desc']);

        if (! $cabang) {
            throw ValidationException::withMessages([
                'rec_areacode' => 'Cabang tidak ditemukan / tidak aktif / bukan milik company yang dipilih.',
            ]);
        }

        $user = User::query()
            ->where('rec_areacode', $cabang->cab_code)
            ->where('usr_loginname', $data['usr_loginname'])
            ->first();

        $invalid = fn () => throw ValidationException::withMessages([
            'usr_loginname' => 'Kombinasi cabang, username, atau password salah.',
        ]);

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            $invalid();
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'usr_loginname' => 'Akun tidak aktif. Hubungi admin.',
            ]);
        }

        if (! $user->canAccessWeb()) {
            throw ValidationException::withMessages([
                'usr_loginname' => 'Akun driver tidak bisa login di panel web. Gunakan aplikasi handheld.',
            ]);
        }

        // Sinkronkan rec_comcode dengan cab_desc terkini (just in case berubah di RCM).
        if ($user->rec_comcode !== $cabang->cab_desc) {
            $user->forceFill(['rec_comcode' => $cabang->cab_desc])->save();
        }

        Auth::guard('drvhub_web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('driver-hub.web.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('drvhub_web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('driver-hub.web.login');
    }

    /**
     * Tampilkan halaman register untuk panel web.
     *
     * Hanya membuat akun dispatcher / admin. Driver tidak boleh
     * register di sini (driver dibuat lewat provisioning RCM).
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('drvhub_web')->check()) {
            return redirect()->route('driver-hub.web.dashboard');
        }

        $companies = DB::connection('rcm')->table('ms_company')
            ->where('rec_status', '1')
            ->orderBy('company_desc')
            ->get(['company_code', 'company_desc']);

        $branches = DB::connection('rcm')->table('ms_cabang')
            ->where('rec_status', '1')
            ->orderBy('cab_desc')
            ->get(['cab_code', 'cab_desc', 'cab_compcode']);

        return view('driver_hub::auth.register', [
            'companies' => $companies,
            'branches'  => $branches,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_code'   => ['required', 'string', 'max:50'],
            'rec_areacode'   => ['required', 'string', 'max:50'],
            'usr_loginname'  => ['required', 'string', 'min:4', 'max:60', 'alpha_dash', 'unique:drv_users,usr_loginname'],
            'usr_loginemail' => ['required', 'email', 'max:120', 'unique:drv_users,usr_loginemail'],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'company_code'   => 'Company',
            'rec_areacode'   => 'Cabang',
            'usr_loginname'  => 'Username',
            'usr_loginemail' => 'Email',
        ]);

        // Validasi Company aktif (tidak disimpan ke drv_users).
        $company = DB::connection('rcm')->table('ms_company')
            ->where('company_code', $data['company_code'])
            ->where('rec_status', '1')
            ->first(['company_code']);

        if (! $company) {
            throw ValidationException::withMessages([
                'company_code' => 'Company tidak ditemukan atau tidak aktif.',
            ]);
        }

        // Validasi Cabang aktif & milik Company.
        $cabang = DB::connection('rcm')->table('ms_cabang')
            ->where('cab_code', $data['rec_areacode'])
            ->where('cab_compcode', $data['company_code'])
            ->where('rec_status', '1')
            ->first(['cab_code', 'cab_desc']);

        if (! $cabang) {
            throw ValidationException::withMessages([
                'rec_areacode' => 'Cabang tidak ditemukan / tidak aktif / bukan milik company yang dipilih.',
            ]);
        }

        $user = User::create([
            'rec_comcode'    => $cabang->cab_desc,
            'rec_areacode'   => $cabang->cab_code,
            'usr_loginname'  => $data['usr_loginname'],
            'usr_loginemail' => $data['usr_loginemail'],
            'password_hash'  => Hash::make($data['password']),
            'usr_rolecode'   => 'pending', // Diisi otomatis saat register, diubah oleh admin saat approval
            'rec_status'     => 0, // <--- Pending approval
        ]);

        return redirect()->route('driver-hub.web.login')
            ->with('status', 'Registrasi berhasil! Akun Anda berstatus PENDING dan menunggu persetujuan Admin.');
    }
}
