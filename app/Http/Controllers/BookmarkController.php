<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    // GET /bookmarks
    public function index(Request $request): View
    {
        $posts = $request->user()->bookmarkedPosts()
            ->where('posts.status', PostStatus::Published)
            ->where('posts.published_at', '<=', now())
            ->with('author.profile', 'category')
            ->withCount('comments')
            ->orderByPivot('created_at', 'desc')   // newest bookmark first
            ->paginate(12);

        return view('bookmarks.index', compact('posts'));
    }

    // POST /posts/{post}/bookmark
    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        // You can only save what you're allowed to see (PostPolicy::view)
        $this->authorize('view', $post);

        $bookmarked = $request->user()->toggleBookmark($post->id);

        // No cache busting needed: the post itself did not change,
        // and per-user state never lives in the shared cache
        return $request->wantsJson()
            ? response()->json(['bookmarked' => $bookmarked])
            : back()->with('success', $bookmarked ? 'Saved to your bookmarks.' : 'Removed from bookmarks.');
    }

    // PATCH /bookmarks/{post}
    public function updateNote(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        // Check existence explicitly. Don't rely on updateExistingPivot()'s return value:
        // it can legitimately be 0 when nothing changed.
        abort_unless($user->isBookmarked($post->id), 404);

        $user->bookmarkedPosts()->updateExistingPivot($post->id, [
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Note saved.');
    }
}
