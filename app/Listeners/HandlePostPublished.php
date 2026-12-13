<?php

namespace App\Listeners;

use App\Events\PostPublished;
use App\Jobs\NotifyFollowers;
use Illuminate\Support\Facades\Cache;

class HandlePostPublished
{
    // No ShouldQueue here - this listener runs synchronously
    // But it dispatches JOBS which run asynchronously

    public function handle(PostPublished $event): void
    {
        $post = $event->post;
        // 1- flush cache immediately (fast - synchronous is fine)
        Cache::forget('posts.featured');
        Cache::forget('home.posts');

        // 2- notify followers in the background (slow - use queue)
        // NotifyFollowers::dispatchSync($post);

        NotifyFollowers::dispatch($post);
    }
}
