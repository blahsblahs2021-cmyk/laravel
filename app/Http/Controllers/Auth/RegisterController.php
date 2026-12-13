<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendWelcomeEmail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Handle the incoming request.
     */
    // GET /register
    public function create(): View
    {
        return view('auth.register');
    }

    // POST /register
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',     // force lowercase
                'email',
                'max:255',
                'unique:users',  // must not already exist
            ],

            'password' => [
                'required',
                'confirmed',     // must match password_confirmation field
                Password::min(8) // minimum 8 chars
                    ->letters()  // must have letters
                    ->numbers(), // must have numbers
            ],
        ]);

        // Create the user
        // Password is hashed automatically by the 'hashed' cast on User model
        $user = User::create($validated);

        // Fire the Registered event
        // This triggers the email verification notification if
        // the User model implements MustVerifyEmail
        event(new Registered($user));

        // Log the user in immediately
        Auth::login($user);

        // Dispatch welcome email job — runs in background after response
        // SendWelcomeEmail::dispatchAfterResponse($user);
        SendWelcomeEmail::dispatch($user);

        // Send to dashboard
        return redirect()->route('dashboard');
    }
}
