<?php

// app/Notifications/PostLikedNotification.php

namespace App\Notifications;

use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PostLikedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Post $post,
        public readonly User $liker,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database'];   // too frequent for email
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'like',
            'title' => "{$this->liker->name} liked your post",
            'body' => $this->post->title,
            'data' => [
                'post_id' => $this->post->id,
                'liker_id' => $this->liker->id,
                'post_url' => route('posts.show', $this->post),
            ],
        ];
    }
}
