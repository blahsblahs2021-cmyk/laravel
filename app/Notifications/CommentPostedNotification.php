<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CommentPostedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // public string $queue = 'notifications';
    public int $tries = 3;

    public function __construct(
        public readonly Comment $comment,
        public readonly Post $post,
    ) {
        $this->onQueue('notifications');
    }

    // ---via() - which channel to use--------------------
    // $notifiable = the User being notified
    // Respect user preferences - only send email if they want it
    public function via(object $notifiable): array
    {
        $channels = ['database']; // always store in DB

        // Only email if user has email notifications enabled
        if ($notifiable->profile?->email_notifications) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    // -- toDatabase() - What goes in our Notification model---------
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'comment',
            'title' => "{$this->comment->author->name} commented on your post",
            'body' => \Str::limit($this->comment->body, 100),
            'data' => [
                'comment_id' => $this->comment->id,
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
            ->subject("{$this->comment->author->name} commented on your post")
            ->greeting("Hi {$notifiable->name}!")
            ->line("{$this->comment->author->name} left a comment on your post:")
            ->line("**\"{$this->post->title}\"**")
            ->line("> {$this->comment->body}")
            ->action('View Comment', route('posts.show', $this->post).'#comment-'.$this->comment->id)
            ->line('Thank you for sharing your knowledge with the community!')
            ->salutation('— The '.config('app.name').' team');
    }
}
