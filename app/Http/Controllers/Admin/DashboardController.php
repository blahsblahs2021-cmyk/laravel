<?php

// app/Http/Controllers/Admin/DashboardController.php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Basic stats — enough to make the page useful right now
        // Cache stats for 5 minutes
        /*$stats = [
            'users'    => User::count(),
            'posts'    => Post::count(),
            'published'=> Post::published()->count(),
            'pending'  => Post::pending()->count(),
            'comments' => Comment::count(),
            'unread'   => Comment::pending()->count(),
        ];*/

        // Cache stats for 5 minutes
        $stats = Cache::remember('admin.stats', 300, function () {
            return [
                'total_posts' => Post::count(),
                'published_posts' => Post::published()->count(),
                'pending_posts' => Post::where('status', PostStatus::Pending)->count(),
                'draft_posts' => Post::where('status', PostStatus::Draft)->count(),
                'total_users' => User::count(),
                'active_users' => User::active()->count(),
                'total_comments' => Comment::count(),
                'pending_comments' => Comment::pending()->count(),
                'total_views' => Post::sum('views_count'),
            ];
        });
        $recentPosts = Post::with('author.profile', 'category')
            ->latest()
            ->take(8)
            ->get();

        $recentUsers = User::with('profile')
            ->latest()
            ->take(8)
            ->get();

        $pendingComments = Comment::with('author.profile', 'post')
            ->pending()
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentPosts', 'recentUsers', 'pendingComments'));
    }
}
