<?php

// app/Services/CacheService.php

namespace App\Services;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CacheService
{
    // ── TTL constants — one place to change them ───────────────

    const TTL_SHORT = 300;    // 5 minutes — changes frequently

    const TTL_MEDIUM = 3600;   // 1 hour — changes occasionally

    const TTL_LONG = 86400;  // 24 hours — rarely changes

    // Check if the current cache driver supports tags
    private bool $supportsTags;

    public function __construct()
    {
        $driver = config('cache.default');
        $this->supportsTags = in_array($driver, ['redis', 'memcached']);
    }

    // Wrapper - use tags if supported, plain keys if not
    private function store(
        string|array $tags,
        string $key,
        int $ttl,
        \Closure $callback
    ): mixed {
        if ($this->supportsTags) {
            return Cache::tags((array) $tags)->remember($key, $ttl, $callback);
        }

        return Cache::remember($key, $ttl, $callback);
    }

    // ── Posts ──────────────────────────────────────────────────

    public function getFeaturedPosts(): Collection
    {
        return $this->store(
            tags: ['posts', 'featured'],
            key: 'posts.featured',
            ttl: self::TTL_MEDIUM,
            callback: fn () => Post::with('author.profile', 'category', 'tags')
                ->withCount('comments')
                ->published()
                ->featured()
                ->latest('published_at')
                ->take(5)
                ->get()
        );
    }

    public function getLatestPosts(int $count = 6): Collection
    {
        return $this->store(
            tags: ['posts', 'home'],
            key: "posts.latest:{$count}",
            ttl: self::TTL_SHORT,
            callback: fn () => Post::with('author.profile', 'category', 'tags')
                ->withCount('comments')
                ->published()
                ->latest('published_at')
                ->take($count)
                ->get()
        );
    }

    public function getPost(string $slug): ?Post
    {
        return Cache::remember("post:slug:{$slug}", self::TTL_MEDIUM, function () use ($slug) {
            return Post::with([
                'author.profile',
                'category',
                'tags',
                'approvedComments' => fn ($q) => $q
                    ->with('author.profile')
                    ->withCount('replies')
                    ->whereNull('parent_id')
                    ->latest(),
            ])
                ->where('slug', $slug)
                ->firstOrFail();
        });
    }

    public function getRelatedPosts(Post $post, int $count = 3): Collection
    {
        return Cache::remember(
            "post:{$post->id}:related:{$count}",
            self::TTL_LONG,
            function () use ($post, $count) {
                return Post::with(['author.profile', 'category'])
                    ->withCount('comments')
                    ->published()
                    ->where('id', '!=', $post->id)
                    ->when($post->category_id,
                        fn ($q) => $q->forCategory($post->category_id))
                    ->latest('published_at')
                    ->take($count)
                    ->get();
            }
        );
    }

    // ── Categories ─────────────────────────────────────────────

    public function getCategories(): Collection
    {
        return $this->store(
            tags: ['categories'],
            key: 'categories.all',
            ttl: self::TTL_LONG,
            callback: fn () => Category::query()
                ->whereHas('publishedPosts')
                ->withCount('publishedPosts')
                ->ordered()
                ->get()
        );
    }

    // ── Tags ───────────────────────────────────────────────────

    public function getPopularTags(int $count = 10): Collection
    {
        return $this->store(
            tags: ['tags'],
            key: "tags.popular:{$count}",
            ttl: self::TTL_LONG,
            callback: fn () => Tag::withCount('posts')
                ->orderByDesc('posts_count')
                ->take(10)
                ->get()
        );
    }

    // ── Stats ──────────────────────────────────────────────────

    public function getSiteStats(): array
    {
        return Cache::remember('stats.site', self::TTL_MEDIUM, function () {
            return [
                'total_posts' => Post::published()->count(),
                'total_users' => User::active()->count(),
                'total_comments' => Comment::approved()->count(),
            ];
        });
    }

    // ── Per-user ───────────────────────────────────────────────

    public function getUnreadCount(int $userId): int
    {
        return Cache::remember(
            "user:{$userId}:unread_count",
            self::TTL_SHORT,
            fn () => Notification::where('user_id', $userId)
                ->whereNull('read_at')
                ->count()
        );
    }

    // ── Cache busting ──────────────────────────────────────────

    public function bustPostCaches(Post $post): void
    {
        if ($this->supportsTags) {
            Cache::tags(['posts'])->flush();
        } else {
            Cache::forget("post:slug:{$post->slug}");
            Cache::forget("post:{$post->id}:related:3");
            Cache::forget('posts.featured');
            Cache::forget('posts.latest:6');
            Cache::forget('stats.site');
        }
    }

    public function bustCategoryCaches(): void
    {
        if ($this->supportsTags) {
            Cache::tags(['categories'])->flush();
        } else {
            Cache::forget('categories.all');
        }

    }

    public function bustTagCaches(): void
    {
        if ($this->supportsTags) {
            Cache::tags(['tags'])->flush();
        } else {
            Cache::forget('tags.popular:10');
        }
    }

    public function bustUserCaches(int $userId): void
    {
        Cache::forget("user:{$userId}:unread_count");
        Cache::forget("user:{$userId}:posts");
    }
}
