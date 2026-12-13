<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Handle the incoming request.
     */
    // GET /verify-email
    // Shown to users who haven't verified yet
    public function notice(Request $request): View|RedirectResponse
    {
        // Already verified — go straight to dashboard
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    // GET /verify-email/{id}/{hash}
    // The link in the verification email points here
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        // Already verified — nothing to do
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard')->with('status', 'already-verified');
        }

        // Mark email as verified — sets email_verified_at timestamp
        // Also fires the Verified event
        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->route('dashboard')->with('status', 'verified');
    }

    // POST /email/verification-notification
    // Resend the verification email
    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        // sendEmailVerificationNotification() — built into Laravel
        // Sends the signed verification URL to the user's email
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
