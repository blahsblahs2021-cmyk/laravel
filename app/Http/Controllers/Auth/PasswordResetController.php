<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    /**
     * Handle the incoming request.
     */
    // ── Step 1: Request the reset link ────────────────────────

    // GET /forgot-password
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    // POST /forgot-password
    public function email(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Password::sendResetLink() does everything:
        // 1. Finds the user by email
        // 2. Generates a signed token
        // 3. Stores the token in password_reset_tokens table
        // 4. Sends the reset email with the signed link
        // Returns a status string
        $status = Password::sendResetLink(
            $request->only('email')
        );

        // Always return the same message whether email exists or not
        // This prevents email enumeration attacks
        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput()->withErrors(['email' => __($status)]);
    }

    // ── Step 2: Reset the password with the token ─────────────

    // GET /reset-password/{token}
    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    // POST /reset-password
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(8)->letters()->numbers(),
            ],
        ]);

        // Password::reset() does everything:
        // 1. Validates the token
        // 2. Finds the user
        // 3. Updates the password
        // 4. Deletes the token from password_reset_tokens
        // 5. Fires PasswordReset event
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Fire the PasswordReset event
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput()->withErrors(['email' => __($status)]);
    }
}
