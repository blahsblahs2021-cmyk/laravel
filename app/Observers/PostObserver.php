<?php

namespace App\Observers;

use App\Enums\PostStatus;
use App\Events\PostPublished;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostSubmittedNotification;
use App\Services\CacheService;
use Illuminate\Support\Facades\Notification;

class PostObserver
{
    public function __construct(
        private CacheService $cache
    ) {}

    /**
     * Handle the Post "created" event.
     */
    // Fires after a post is created
    public function created(Post $post): void
    {
        $this->cache->bustPostCaches($post);
        $this->notifyEditorsIfPending($post);
        \Log::info('Post created', ['id' => $post->id]);
    }

    /**
     * Handle the Post "updated" event.
     */
    // Fires after a post is updated
    public function updated(Post $post): void
    {
        // Always bust when a post changes
        $this->cache->bustPostCaches($post);

        // Auto-fire PostPublished when statis changes to published
        if ($post->wasChanged('status')) {
            $this->notifyEditorsIfPending($post);

            if ($post->status === PostStatus::Published) {
                PostPublished::dispatch($post);
            }
        }
    }

    /**
     * Handle the Post "deleted" event.
     */
    // Fires before a post is deleted
    /*public function deleting(Post $post): void
    {
        //Clean up files - already in booted() but could move here
        if($post->cover_image){
            \Storage::disk('public')->delete($post->cover_image);
        }
    }*/

    public function deleted(Post $post): void
    {
        $this->cache->bustPostCaches($post);
        \Log::info('Post deleted', ['id' => $post->id]);
    }

    /**
     * Handle the Post "restored" event.
     */
    public function restored(Post $post): void
    {
        \Log::info('Post restored', ['id' => $post->id]);
    }

    private function notifyEditorsIfPending(Post $post): void
    {
        if ($post->status !== PostStatus::Pending) {
            return;
        }

        $editors = User::editors()->where('id', '!=', $post->user_id)->get();

        Notification::send(
            $editors,
            new PostSubmittedNotification($post->loadMissing('author'))
        );
    }
}
