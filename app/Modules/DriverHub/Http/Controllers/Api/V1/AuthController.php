<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * POST /api/v1/driver-hub/auth/login
     *
     * Body:
     *   - branch_id (int)
     *   - username  (string)
     *   - password  (string)
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:drvhub_branches,id'],
            'username'  => ['required', 'string', 'max:60'],
            'password'  => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('branch_id', $data['branch_id'])
            ->where('username', $data['username'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return $this->fail('Username atau password salah.', 401);
        }

        if ($user->status !== 'active') {
            return $this->fail('Akun belum diverifikasi admin (status: ' . $user->status . ').', 403);
        }

        // Generate token random. Disimpan langsung di kolom users.auth_token.
        $token = (string) Str::ulid() . Str::random(16);
        $user->forceFill([
            'auth_token'    => $token,
            'last_login_at' => now(),
        ])->save();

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
     * Driver baru. Status default = 'pending', menunggu admin verifikasi.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:drvhub_branches,id'],
            'username'  => ['required', 'string', 'min:4', 'max:60', Rule::unique('drvhub_users', 'username')],
            'email'     => ['required', 'email', 'max:120', Rule::unique('drvhub_users', 'email')],
            'phone'     => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:150'],
            'password'  => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'branch_id'     => $data['branch_id'],
            'username'      => $data['username'],
            'email'         => $data['email'],
            'phone'         => $data['phone'] ?? null,
            'password_hash' => Hash::make($data['password']),
            'full_name'     => $data['full_name'],
            'role'          => 'driver',
            'status'        => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'data'    => ['id' => $user->id, 'username' => $user->username],
            'message' => 'Registrasi diterima. Menunggu verifikasi admin.',
            'errors'  => null,
        ], 201);
    }

    private function presentUser(User $user): array
    {
        $user->load('branch.company');

        return [
            'id'        => $user->id,
            'username'  => $user->username,
            'email'     => $user->email,
            'phone'     => $user->phone,
            'full_name' => $user->full_name,
            'role'      => $user->role,
            'status'    => $user->status,
            'branch'    => $user->branch ? [
                'id'   => $user->branch->id,
                'code' => $user->branch->code,
                'name' => $user->branch->name,
                'company' => $user->branch->company ? [
                    'id'   => $user->branch->company->id,
                    'code' => $user->branch->company->code,
                    'name' => $user->branch->company->name,
                ] : null,
            ] : null,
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
