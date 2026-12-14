<?php

namespace App\Jobs;

use App\Jobs\Middleware\RateLimitedByUser;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class SendWelcomeEmail implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    // public string $queue   = 'emails';
    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(public readonly User $user)
    {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        // Re-fetch to ensure fresh data
        $user = User::find($this->user->id);

        if (! $user) {
            return;
        }

        \Mail::to($user->email)
            ->send(new WelcomeMail($user));
    }

    public function failed(\Throwable $e): void
    {
        \Log::error('Welcome email failed', [
            'user_id' => $this->user->id,
            'error' => $e->getMessage(),
        ]);
    }

    public function middleware(): array
    {
        return [
            new RateLimitedByUser,

            // Built-in: prevent same job from running simultaneously
            new WithoutOverlapping((string) $this->user->id),

            // Built-in: rate limit using Laravel's rate limiter
            new RateLimited('emails'),
        ];
    }
}
