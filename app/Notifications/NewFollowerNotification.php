<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewFollowerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // public string $queue = 'notifications';

    public function __construct(
        public readonly User $follower,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        // Only database for follow notifications — not worth an email
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'follow',
            'title' => "{$this->follower->name} started following you",
            'body' => null,
            'data' => [
                'follower_id' => $this->follower->id,
                'follower_username' => $this->follower->profile?->username,
                'follower_url' => $this->follower->profile?->username
                    ? route('profile.show', $this->follower->profile->username)
                    : '#',
            ],
        ];
    }
}
