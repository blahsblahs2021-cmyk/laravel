<?php

// app/Listeners/PostEventSubscriber.php

namespace App\Listeners;

use App\Events\CommentPosted;
use App\Events\PostPublished;
use Illuminate\Events\Dispatcher;

class PostEventSubscriber
{
    // Handle PostPublished
    public function onPostPublished(PostPublished $event): void
    {
        \Log::info('Post published', ['id' => $event->post->id]);
        // notification logic
    }

    // Handle CommentPosted
    public function onCommentPosted(CommentPosted $event): void
    {
        \Log::info('Comment posted', ['id' => $event->comment->id]);
        // ..notification logic
    }

    // Subscribe method - maps events to methods
    public function subscribe(Dispatcher $events): array
    {
        return [
            PostPublished::class => 'onPostPublished',
            CommentPosted::class => 'onCommentPosted',
        ];
    }
}
