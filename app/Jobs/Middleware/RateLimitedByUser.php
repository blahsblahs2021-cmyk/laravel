<?php

// app/Jobs/Middleware/RateLimitedByUser.php

namespace App\Jobs\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;

class RateLimitedByUser
{
    public function handle(object $job, Closure $next): void
    {
        // Allow max 5 email jobs per minute per user
        $key = 'email-job:'.$job->user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            // Release back to queue — retry in 60 seconds
            $job->release(60);

            return;
        }

        RateLimiter::hit($key, 60);

        $next($job);
    }
}
