<?php

namespace App\Listeners;

use App\Events\PostPublished;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;

// ShouldQueue - this listener runs in the background
// Without it - runs synchronously, blocks the response
class SendPostPublishedNotification implements ShouldQueue
{
    // Which queue to use - 'notifications' or 'default
    public string $queue = 'notifications';

    // how many times to retry if it fails
    public int $tries = 3;

    // Seconds to wait before retrying
    public int $backoff = 60;

    /**
     * Handle the event.
     */
    public function handle(PostPublished $event): void
    {
        $post = $event->post;
        // Notify all users who follow the author
        // For now - notify all active users (followers in module 6)
        User::active()
            ->where('id', '!=', $post->user_id)
            ->each(function (User $user) use ($post) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'system',
                    'title' => "{$post->author->name} published a new post",
                    'body' => $post->title,
                    'data' => [
                        'post_id' => $post->id,
                        'post_url' => route('posts.show', $post),
                    ],
                ]);
            });
    }
}
