<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PostPublishedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly Post $post
    ) {
        $this->onQueue('notifications');
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // only database - don't spam email for every new post
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'system',
            'title' => "{$this->post->author->name} published a new post",
            'body' => $this->post->title,
            'data' => [
                'post_id' => $this->post->id,
                'post_url' => route('posts.show', $this->post),
            ],
        ];
    }
}
