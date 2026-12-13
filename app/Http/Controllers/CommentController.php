<?php

namespace App\Http\Controllers;

use App\Events\CommentPosted;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CommentController extends Controller
{
    // POST /posts/{post}/comments
    public function store(Request $request, Post $post): RedirectResponse
    {
        $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        // Rate limit: max 5 commnets per minute per user
        $key = "commnet_rate:{$request->user()->id}";
        $limit = 5;
        $window = 60; // seconds

        $attempts = Cache::get($key, 0);
        if ($attempts >= $limit) {
            return back()
                ->withErrors(['body' => 'You are posting too fast. Please wait a minute.'])
                ->withInput();
        }
        // Increment counter
        Cache::put($key, $attempts + 1, $window);

        $approved = $request->user()->isTrustedCommenter();

        $comment = $post->comments()->create([
            'user_id' => auth()->id(),
            'body' => $request->body,
            'is_approved' => $approved, // true, // auto-approve for now
            // Module 5 adds moderation queue
            'ip_address' => $request->ip(),
        ]);
        // Fires event - listener handle notifications
        // only notify the post author once the comment is actually visible
        if ($approved) {
            CommentPosted::dispatch(
                $comment->load('author'),
                $post
            );
        }

        return redirect()
            ->to(route('posts.show', $post).'#comments')
            ->with('success', $approved ? 'Comment posted.' : 'Your comment is awaiting moderation.');
    }

    // DELETE /comments/{comment}
    public function destroy(Comment $comment): RedirectResponse
    {
        $post = $comment->post;

        abort_unless(
            auth()->id() === $comment->user_id || auth()->user()->is_admin,
            403
        );

        $comment->delete();

        return redirect()
            ->to(route('posts.show', $post).'#comments')
            ->with('success', 'Comment deleted.');
    }
}
