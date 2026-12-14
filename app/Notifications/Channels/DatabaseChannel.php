<?php

namespace App\Notifications\Channels;

use App\Models\Notification;
use Illuminate\Notifications\Notification as LaravelNotification;
use LogicException;

class DatabaseChannel
{
    public function send(object $notifiable, LaravelNotification $notification): void
    {
        if (! method_exists($notification, 'toDatabase')) {
            throw new LogicException(sprintf(
                'Notification [%s] must define a toDatabase method.',
                $notification::class,
            ));
        }

        $data = $notification->toDatabase($notifiable);

        Notification::create([
            'user_id' => $notifiable->id,
            'type' => $data['type'] ?? 'system',
            'title' => $data['title'] ?? '',
            'body' => $data['body'] ?? null,
            'data' => $data['data'] ?? [],
            'read_at' => null,
        ]);
    }
}
