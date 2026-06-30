<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Auth API. Kolom mengikuti konvensi legacy:
 *   usr_loginname, usr_loginemail, usr_rolecode, password_hash, auth_token,
 *   rec_status (1=aktif/0=nonaktif), rec_areacode (= ms_cabang.cab_code),
 *   rec_comcode (= ms_cabang.cab_desc).
 */
class AuthController extends Controller
{
    /**
     * POST /api/v1/driver-hub/auth/login
     *
     * Body:
     *   - usr_loginname (string, unique di drv_users)
     *   - password      (string)
     *
     * Driver di handheld TIDAK perlu memilih company/branch — area diambil
     * otomatis dari kolom `rec_areacode` user.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'usr_loginname' => ['required', 'string', 'max:60'],
            'password'      => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('usr_loginname', $data['usr_loginname'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return $this->fail('Username atau password salah.', 401);
        }

        if (! $user->isActive()) {
            return $this->fail('Akun tidak aktif. Hubungi admin.', 403);
        }

        // Handheld khusus driver. Dispatcher & admin login lewat panel web.
        if (! $user->isDriver()) {
            return $this->fail('Akun ini bukan driver. Gunakan panel web untuk login.', 403);
        }

        $token = (string) Str::ulid() . Str::random(16);
        $user->forceFill(['auth_token' => $token])->save();

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user'  => $this->presentUser($user),
            ],
            'message' => 'Login sukses.',
            'errors'  => null,
        ]);
    }

    /**
     * POST /api/v1/driver-hub/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['auth_token' => null])->save();

        return response()->json([
            'success' => true,
            'data'    => null,
            'message' => 'Logout sukses.',
            'errors'  => null,
        ]);
    }

    /**
     * POST /api/v1/driver-hub/auth/update-password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user = $request->user();
        $user->password_hash = Hash::make($data['new_password']);
        $user->is_password_expired = false;
        $user->save();

        return response()->json([
            'success' => true,
            'data'    => null,
            'message' => 'Password berhasil diubah.',
            'errors'  => null,
        ]);
    }

    /**
     * GET /api/v1/driver-hub/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->presentUser($request->user()),
            'message' => null,
            'errors'  => null,
        ]);
    }

    /**
     * POST /api/v1/driver-hub/auth/register
     *
     * Body:
     *   - company_code  (string, ms_company.company_code)
     *   - rec_areacode  (string, ms_cabang.cab_code — harus milik company tsb)
     *   - usr_loginname (string, unique)
     *   - usr_loginemail(string, unique)
     *   - password      (string, min 6, confirmed)
     *
     * rec_comcode otomatis = ms_cabang.cab_desc dari cabang yang dipilih.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_code'   => ['required', 'string', 'max:50'],
            'rec_areacode'   => ['required', 'string', 'max:50'],
            'usr_loginname'  => ['required', 'string', 'min:4', 'max:60', Rule::unique('drv_users', 'usr_loginname')],
            'usr_loginemail' => ['required', 'email', 'max:120', Rule::unique('drv_users', 'usr_loginemail')],
            'password'       => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $cabang = DB::table('ms_cabang')
            ->where('cab_code', $data['rec_areacode'])
            ->where('cab_compcode', $data['company_code'])
            ->where('rec_status', '1')
            ->first(['cab_code', 'cab_desc', 'cab_compcode']);

        if (! $cabang) {
            throw ValidationException::withMessages([
                'rec_areacode' => 'Cabang tidak ditemukan / tidak aktif / bukan milik company yang dipilih.',
            ]);
        }

        $user = User::create([
            'rec_areacode'   => $cabang->cab_code,
            'rec_comcode'    => $cabang->cab_desc,
            'usr_loginname'  => $data['usr_loginname'],
            'usr_loginemail' => $data['usr_loginemail'],
            'password_hash'  => Hash::make($data['password']),
            'usr_rolecode'   => 'driver',
            'rec_status'     => 1,
        ]);

        return response()->json([
            'success' => true,
            'data'    => ['id' => $user->id, 'usr_loginname' => $user->usr_loginname],
            'message' => 'Registrasi berhasil.',
            'errors'  => null,
        ], 201);
    }

    private function presentUser(User $user): array
    {
        // Driver bisa login dari mana saja — TIDAK perlu lookup ke
        // RCM_HGS_DUMMY.ms_cabang / ms_company. Cukup pakai field snapshot
        // yang sudah tersimpan di drv_users (rec_areacode = cab_code,
        // rec_comcode = cab_desc) supaya endpoint tetap online walau
        // koneksi rcm sedang down / area driver tidak ada di RCM.
        return [
            'id'             => $user->id,
            'usr_loginname'  => $user->usr_loginname,
            'usr_loginemail' => $user->usr_loginemail,
            'usr_rolecode'   => $user->usr_rolecode,
            'rec_status'     => (int) $user->rec_status, // 1/0
            'rec_areacode'   => (string) $user->rec_areacode,
            'rec_comcode'    => (string) $user->rec_comcode,
            'usr_fullname'   => $user->usr_fullname,
            'is_password_expired' => (bool) $user->is_password_expired,
            'branch'         => null,
            'company'        => null,
        ];
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data'    => null,
            'message' => $message,
            'errors'  => null,
        ], $status);
    }
}
