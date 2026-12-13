<?php

namespace App\Listeners;

use App\Events\PostPublished;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// This one is fast - no need to queue it
class FlushPostCache implements ShouldQueue
{
    /**
     * Handle the event.
     */
    public function handle(PostPublished $event): void
    {

        Log::info('PostPublished listener executed', [
            'post_id' => $event->post->id,
        ]);
        // Flash all cases post queries
        // Cache tags let you invalidate a group at once
        if (config('cache.default') === 'redis') {
            Cache::tags(['posts', 'home'])->flush();
        } else {
            // File cache doesn't support tags - fluch specific keys
            Cache::forget('posts.featured');
            Cache::forget('posts.latest');
            Cache::forget('home.posts');
        }
    }
}
