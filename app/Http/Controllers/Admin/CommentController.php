<?php

namespace App\Http\Controllers\Admin;

use App\Events\CommentPosted;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Notifications\CommentRejectedNotification;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $comments = Comment::with([
            'author.profile',
            // include soft-deleted posts so a deleted post can't crash the list
            'post' => fn ($query) => $query->withoutGlobalScope(SoftDeletingScope::class),
        ])
            ->when($request->filled('status') && $request->status === 'pending',
                fn ($q) => $q->pending())
            ->when($request->filled('status') && $request->status === 'approved',
                fn ($q) => $q->approved())
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'all' => Comment::count(),
            'pending' => Comment::pending()->count(),
            'approved' => Comment::approved()->count(),
        ];

        return view('admin.comments.index', compact('comments', 'counts'));
    }

    // PATCH /admin/comments/{comment}/approve
    public function approve(Comment $comment): RedirectResponse
    {
        Gate::authorize('approve', $comment);

        if ($comment->is_approved) {
            return back()->with('info', 'That comment is already approved.');
        }

        $comment->approve();

        // CommentPosted::dispatch($comment->load('author'), $comment->post);

        // Only now is the comment visible, so only now tell the post author
        $this->announce($comment);

        return back()->with('success', 'Comment approved.');
    }

    // DELETE /admin/comments/{comment}
    // Shown as Reject for pending comments and "Delete" for approved ones
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $wasPending = ! $comment->is_approved;
        $commenter = $comment->author;
        $post = $comment->post;
        // $comment->delete();
        // return back()->with('success', 'Comment deleted.');

        $comment->reject();
        if ($wasPending && $commenter && $post) {
            $commenter->notify(new CommentRejectedNotification($post));
        }

        return back()->with('success', $wasPending ? 'Comment rejected' : 'Comment deleted.');
    }

    // Bulk actions - approve all or delete all selected
    // POST /admin/comments/bulk
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,delete'],
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:comments,id'],
        ]);

        // $comments = Comment::whereIn('id', $request->ids);
        // Eager load: this is a collection, and lazy loading is disabled in dev
        $comments = Comment::with('author', 'post.author')
            ->whereIn('id', $data['ids'])
            ->get();

        if ($data['action'] === 'approve') {
            // $count = $comments->count();
            // $comments->update(['is_approved' => true]);
            // return back()->with('success', "{$count} comments approved.");
            $pending = $comments->filter(fn (Comment $comment) => ! $comment->is_approved);

            // A loop not a bulk update(), so every approval
            foreach ($pending as $comment) {
                $comment->approve();
                $this->announce($comment);
            }

            return back()->with('success', "{$pending->count()} comments approved.");
        }

        /*if ($request->action === 'delete') {
            $count = $comments->count();
            $comments->delete();
            return back()->with('success', "{$count} comments deleted.");
        }*/

        // each->reject() calls the model method, so the observer keeps counts right
        $comments->each->reject();

        return back()->with('success', "{$comments->count()} comments removed.");
    }

    // Fire the even that notifies the post's author
    private function announce(Comment $comment): void
    {
        $comment->loadMissing('author', 'post.author');

        if ($comment->post) {   // null when the post was deleted
            CommentPosted::dispatch($comment, $comment->post);
        }
    }
}
