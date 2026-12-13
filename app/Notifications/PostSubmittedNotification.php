<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PostSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Post $post)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'system',
            'title' => "{$this->post->author->name} submitted a post for review",
            'body' => $this->post->title,
            'data' => [
                'post_id' => $this->post->id,
                'post_url' => route('admin.posts.index', ['status' => 'pending']),
            ],
        ];
    }
}
