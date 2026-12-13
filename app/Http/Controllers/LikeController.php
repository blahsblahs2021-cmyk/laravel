<?php

// app/Http/Controllers/LikeController.php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostLikedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LikeController extends Controller
{
    // POST /posts/{post}/like
    public function post(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        // Reuses PostPolicy::view: you can only like what you're allowed to see
        $this->authorize('view', $post);

        $liked = $post->toggleLike($request->user());

        // The show page serves a cached copy of the post: drop it so the count is fresh
        Cache::forget("post:slug:{$post->slug}");

        if ($liked) {
            $this->notifyAuthor($post, $request->user());
        }

        return $this->respond($request, $liked, $post->likes_count);
    }

    // POST /comments/{comment}/like
    public function comment(Request $request, Comment $comment): JsonResponse|RedirectResponse
    {
        abort_unless($comment->is_approved, 404);

        $comment->loadMissing('post');
        $this->authorize('view', $comment->post);

        $liked = $comment->toggleLike($request->user());

        Cache::forget("post:slug:{$comment->post->slug}");

        return $this->respond($request, $liked, $comment->likes_count);
    }

    private function notifyAuthor(Post $post, User $liker): void
    {
        // Never notify someone about liking their own post
        if ($post->user_id === $liker->id) {
            return;
        }

        // Like → unlike → like again must not spam the author:
        // skip if this person already has a like notification for this post
        $alreadyNotified = AppNotification::where('user_id', $post->user_id)
            ->where('type', 'like')
            ->where('data->post_id', $post->id)
            ->where('data->liker_id', $liker->id)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $post->loadMissing('author');
        $post->author->notify(new PostLikedNotification($post, $liker));
    }

    // Fetch calls (Accept: application/json) get JSON, plain form posts get a redirect
    private function respond(Request $request, bool $liked, int $count): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['liked' => $liked, 'count' => $count])
            : back();
    }
}
