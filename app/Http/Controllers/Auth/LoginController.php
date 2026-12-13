<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Handle the incoming request.
     */
    // GET /login
    public function create(): View
    {
        return view('auth.login');
    }

    // POST /login
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate input
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 2. Rate limiting — max 5 attempts per email+IP per minute
        $this->ensureIsNotRateLimited($request);

        // 3. Attempt login
        // attempt() checks credentials against the users table
        // Second argument = remember me (creates long-lived cookie)
        if (! Auth::attempt(
            $request->only('email', 'password'),
            $request->boolean('remember')
        )) {
            // Login failed — increment the rate limiter counter
            RateLimiter::hit($this->throttleKey($request));

            // Throw validation exception — redirects back with error
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
                // 'These credentials do not match our records.'
            ]);
        }

        // 4. Login succeeded — clear rate limiter
        RateLimiter::clear($this->throttleKey($request));

        // 5. Regenerate session ID — prevents session fixation attacks
        // This is a critical security step — never skip it
        $request->session()->regenerate();

        // 6. Redirect to intended URL or dashboard
        // intended() checks if the user was trying to visit a URL
        // before being redirected to login — sends them back there
        return redirect()->intended(route('dashboard'));
    }

    // Rate limiting helpers

    private function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        // How many seconds until the limiter resets
        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
            // 'Too many login attempts. Please try again in X seconds.'
        ]);
    }

    // Unique key per email+IP combination
    private function throttleKey(Request $request): string
    {
        return Str::transliterate(
            Str::lower($request->input('email')).'|'.$request->ip()
        );
    }
}
