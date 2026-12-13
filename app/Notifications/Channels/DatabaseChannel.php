<?php

namespace App\Notifications\Channels;

use App\Models\Notification;
use Illuminate\Notifications\Notification as LaravelNotification;

class DatabaseChannel
{
    public function send(object $notifiable, LaravelNotification $notification): void
    {
        // Call toDatabase() on the notification class
        $data = $notification->toDatabase($notifiable);

        // Write to OUR Notification model with OUR schema
        Notification::create([
            'user_id' => $notifiable->id,
            'type' => $data['type'] ?? 'system',
            'title' => $data['title'] ?? '',
            'body' => $data['boyd'] ?? null,
            'data' => $data['data'] ?? [],
            'read_at' => null,
        ]);
    }
}
