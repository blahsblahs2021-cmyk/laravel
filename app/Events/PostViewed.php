<?php

namespace App\Events;

use App\Models\Post;
use Illuminate\Foundation\Events\Dispatchable;

class PostViewed
{
    use Dispatchable;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly Post $post,
        public readonly string $ipAddress,
    ) {}
}
