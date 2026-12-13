<?php

// app/Jobs/NotifyFollowers.php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostPublishedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyFollowers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // public string $queue   = 'notifications';
    public int $tries = 3;

    public int $timeout = 300; // could have many followers

    public function __construct(public readonly Post $post)
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $post = Post::with('author')->find($this->post->id);

        if (! $post || ! $post->is_published) {
            return;
        }

        // For now — notify all active users except the author
        // Module 6 adds proper follower relationships
        // User::active()
        //    ->where('id', '!=', $post->user_id)
        $post->author->followers()
            ->where('is_active', true)
            // ->select('id') // only need IDs — efficient
            ->chunk(50, function ($followers) use ($post) {
                foreach ($followers as $follower) {
                    // notify() respects via() - sends to correct channels
                    // ShouldQueue on the notification = each one queued separately
                    $follower->notify(new PostPublishedNotification($post));
                }

                // chunk(100) — process 100 users at a time
                // Never loads all users into memory at once
                /*$notifications = $users->map(fn($user) => [
                     'user_id'    => $user->id,
                     'type'       => 'system',
                     'title'      => "{$post->author->name} published a new post",
                     'body'       => $post->title,
                     'data'       => json_encode([
                         'post_id'  => $post->id,
                         'post_url' => route('posts.show', $post),
                     ]),
                     'created_at' => now(),
                     'updated_at' => now(),
                 ])->toArray();

                 // Bulk insert — one query per chunk
                 Notification::insert($notifications);*/
            });
    }

    public function failed(\Throwable $e): void
    {
        \Log::error('NotifyFollowers failed', [
            'post_id' => $this->post->id,
            'error' => $e->getMessage(),
        ]);
    }
}
