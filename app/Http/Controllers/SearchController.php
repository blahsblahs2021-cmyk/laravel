<?php

// app/Http/Controllers/SearchController.php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private CacheService $cache) {}

    public function __invoke(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $term = trim($data['q'] ?? '');
        $posts = null;

        // Under 2 characters, '%a%' would match half the table: don't run it
        if (mb_strlen($term) >= 2) {

            $search = Post::search($term)
                ->where('status', PostStatus::Published->value)   // never leak drafts
                ->orderBy('published_at', 'desc');

            if (! empty($data['category'])) {
                $search->where('category_id', (int) $data['category']);
            }

            $posts = $search->paginate(12)->withQueryString();

            // Explicit eager loading: the same effect as with(), and it never
            // trips preventLazyLoading. Call them separately: on a paginator,
            // load() returns the inner collection, not the paginator.
            $posts->load('author.profile', 'category', 'tags');
            $posts->loadCount('comments');
        }

        return view('search.index', [
            'term' => $term,
            'posts' => $posts,
            'categories' => $this->cache->getCategories(),
            'bookmarkedIds' => ($posts && auth()->check())
                ? auth()->user()->bookmarkedIds($posts->getCollection()->pluck('id'))
                : null,
        ]);
    }
}
