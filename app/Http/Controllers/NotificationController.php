<?php

// app/Http/Controllers/NotificationController.php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // POST /notifications/{notification}/read
    public function markAsRead(Notification $notification): RedirectResponse
    {
        // Ensure user owns this notification
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->markAsRead();

        // Bust unread count cache
        \Cache::forget("user:{$notification->user_id}:unread_count");

        // Redirect to the related content if data has a URL
        $url = $notification->data['post_url']
            ?? $notification->data['follower_url']
            ?? route('dashboard');

        return redirect($url);
    }

    // POST /notifications/read-all
    public function markAllAsRead(Request $request): RedirectResponse
    {
        auth()->user()
            ->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        \Cache::forget('user:'.auth()->id().':unread_count');

        return back()->with('success', 'All notifications marked as read.');
    }

    // DELETE /notifications/{notification}
    public function destroy(Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->delete();

        return back();
    }
}
