<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the change password form.
     */
    public function editPassword(): View
    {
        return view('driver_hub::dispatcher.profile.password');
    }

    /**
     * Update the logged-in user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();

        // Validasi password lama manual karena attribute 'password' pada model User ini dinamai 'password_hash'
        if (!Hash::check($request->current_password, $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak cocok dengan catatan kami.']);
        }

        $user->forceFill([
            'password_hash' => Hash::make($request->password),
        ])->save();

        return back()->with('success', 'Password Anda berhasil diubah.');
    }
}
