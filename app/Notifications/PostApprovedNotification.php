<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Post $post,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->profile?->email_notifications) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'system',
            'title' => 'Your post was approved and published',
            'body' => $this->post->title,
            'data' => [
                'post_id' => $this->post->id,
                'post_slug' => $this->post->slug,
                'post_url' => route('posts.show', $this->post),
            ],
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your post has been approved!')
            ->greeting("Great news, {$notifiable->name}!")
            ->line('Your post has been approved and is now live:')
            ->line("**\"{$this->post->title}\"**")
            ->action('View Your Post', route('posts.show', $this->post))
            ->line('Keep writing and sharing your knowledge!');
    }
}
