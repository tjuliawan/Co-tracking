<?php

namespace App\Modules\DriverHub\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard panel web Driver_Hub: hanya dispatcher / admin / super_admin yang
 * boleh masuk. Driver akan ditolak (mereka login lewat handheld).
 */
class EnsureWebUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('drvhub_web')->user();

        if (! $user) {
            return redirect()->route('driver-hub.web.login');
        }

        if (! $user->isActive() || ! $user->canAccessWeb()) {
            Auth::guard('drvhub_web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('driver-hub.web.login')
                ->withErrors(['usr_loginname' => 'Akun tidak diizinkan mengakses panel web.']);
        }

        // Pastikan controller bawah bisa baca user lewat $request->user()
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
