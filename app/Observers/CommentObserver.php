<?php

// app/Observers/CommentObserver.php

namespace App\Observers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;

class CommentObserver
{
    public function __construct(private CacheService $cache) {}

    public function created(Comment $comment): void
    {
        if ($comment->is_approved) {
            $this->adjustPostCount($comment, +1);
        }

        Cache::forget('admin.stats');   // dashboard "pending" numbers
    }

    public function updated(Comment $comment): void
    {
        if ($comment->wasChanged('is_approved')) {
            $this->adjustPostCount($comment, $comment->is_approved ? +1 : -1);
        }

        Cache::forget('admin.stats');
    }

    public function deleted(Comment $comment): void
    {
        if ($comment->is_approved) {
            $this->adjustPostCount($comment, -1);
        }

        Cache::forget('admin.stats');
    }

    private function adjustPostCount(Comment $comment, int $delta): void
    {
        $post = Post::withTrashed()->find($comment->post_id);

        if (! $post) {
            return;
        }

        // Query-level update: fires no Post model events
        $query = Post::withTrashed()->whereKey($post->id);

        if ($delta > 0) {
            $query->increment('comments_count');
        } else {
            // never go below zero (the column is unsigned)
            $query->where('comments_count', '>', 0)->decrement('comments_count');
        }

        // The cached post page contains its approved comments, so clear it
        $this->cache->bustPostCaches($post);
    }
}
