<?php

// app/Http/Controllers/Admin/PostController.php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Notifications\PostApprovedNotification;
use App\Notifications\PostRejectedNotification;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $posts = Post::with('author.profile', 'category')
            ->withCount('comments')
            ->when($request->filled('status'),
                fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'),
                fn ($q) => $q->search($request->search))
            ->when($request->filled('category'),
                fn ($q) => $q->forCategory($request->category))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $categories = Category::ordered()->get();

        $counts = [
            'all' => Post::count(),
            'published' => Post::where('status', PostStatus::Published)->count(),
            'pending' => Post::where('status', PostStatus::Pending)->count(),
            'draft' => Post::where('status', PostStatus::Draft)->count(),
            'rejected' => Post::where('status', PostStatus::Rejected)->count(),
        ];

        return view('admin.posts.index',
            compact('posts', 'categories', 'counts'));
    }

    public function approve(Post $post): RedirectResponse
    {
        Gate::authorize('approve', $post); // PostPolicy::approve, editors and admins
        $post->approve(auth()->user());

        // Notify the author
        $post->author->notify(new PostApprovedNotification($post));

        // Bust cache
        app(CacheService::class)->bustPostCaches($post);

        return back()->with('success', "Post \"{$post->title}\" approved.");
    }

    public function reject(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('approve', $post);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $post->reject($validated['reason'], auth()->user());
        $post->author->notify(new PostRejectedNotification($post, $validated['reason']));

        return back()->with('success', 'Post rejected and the author was notified.');
    }

    public function feature(Post $post): RedirectResponse
    {
        $post->update(['is_featured' => ! $post->is_featured]);

        $action = $post->fresh()->is_featured ? 'featured' : 'unfeatured';

        app(CacheService::class)->bustPostCaches($post);

        return back()->with('success', "Post {$action}.");
    }

    public function destroy(Post $post): RedirectResponse
    {
        $title = $post->title;
        $post->delete();

        return back()->with('success', "Post \"{$title}\" deleted.");
    }

    public function preview(Post $post): View
    {
        $post->load([
            'author.profile',
            'category',
            'tags',

            // Comments and their authors
            'approvedComments.author.profile',
            // Replies and their authors
            'approvedComments.replies.author.profile',
        ]);

        return view('admin.posts.preview', compact('post'));
    }
}
