<?php

namespace App\Modules\DriverHub\Http\Middleware;

use App\Modules\DriverHub\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dev-only auth: ambil Bearer token dari header Authorization,
 * cocokkan dengan drvhub_users.auth_token. Tidak ada expiry.
 *
 * Akan diganti Sanctum begitu paketnya dipasang.
 */
class DevTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            return $this->unauthorized('Authorization Bearer token wajib.');
        }

        $user = User::query()
            ->where('auth_token', $token)
            ->where('status', 'active')
            ->first();

        if (! $user) {
            return $this->unauthorized('Token tidak valid atau user tidak aktif.');
        }

        // Inject user ke request agar $request->user() bekerja.
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'success' => false,
            'data'    => null,
            'message' => $message,
            'errors'  => null,
        ], 401);
    }
}
