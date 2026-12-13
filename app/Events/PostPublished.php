<?php

namespace App\Events;

use App\Models\Post;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostPublished
{
    use Dispatchable;           // adds static dispatch() method
    use InteractsWithSockets;   // needed if broadcasting
    use SerializesModels;       // Safely serializes Eloquent models for queues

    /**
     * Create a new event instance.
     */
    public function __construct(
        // public - listenerss can access $event->post
        public readonly Post $post
    ) {}

}
