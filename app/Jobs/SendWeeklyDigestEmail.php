<?php

// app/Jobs/SendWeeklyDigestEmail.php

namespace App\Jobs;

use App\Mail\WeeklyDigestMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendWeeklyDigestEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // public string $queue   = 'emails';
    public int $tries = 3;

    public int $timeout = 60;

    // Backoff — wait longer between each retry
    public array $backoff = [60, 300, 600];

    public function __construct(
        public readonly User $user,
    ) {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        // Re-fetch to ensure the user still exists and still wants emails
        $user = User::with('profile')->find($this->user->id);

        if (! $user) {
            return; // user deleted — skip silently
        }

        if (! $user->profile?->email_notifications) {
            return; // user opted out — skip silently
        }

        if (! $user->hasVerifiedEmail()) {
            return; // unverified email — skip
        }

        Mail::to($user->email, $user->name)
            ->send(new WeeklyDigestMail($user));
    }

    public function failed(\Throwable $e): void
    {
        \Log::error('SendWeeklyDigestEmail failed', [
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'error' => $e->getMessage(),
        ]);
    }
}
