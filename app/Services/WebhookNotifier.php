<?php

// app/Services/WebhookNotifier.php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\Http;

class WebhookNotifier
{
    public function postPublished(Post $post): bool
    {
        $url = config('services.webhook.url');

        if (! $url) {
            return false;
        }

        return Http::timeout(5)
            ->retry(2, 200, throw: false)       // 2 tries, 200ms apart; hand back the failure instead of throwing
            ->post($url, [
                'event' => 'post.published',
                'title' => $post->title,
                'url' => route('posts.show', $post),
            ])
            ->successful();
    }
}
