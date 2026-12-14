<?php

use App\Models\Post;
use App\Services\CacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_caches_posts(): void
    {
        $cache = Cache::spy(); // spy — records all calls but doesn't fake

        $this->get('/');

        // Assert remember was called with the right key
        $cache->shouldHaveReceived('remember')
            ->withArgs(fn ($key) => str_starts_with($key, 'posts.latest'))
            ->once();
    }

    public function test_cache_busted_when_post_updated(): void
    {
        Cache::flush(); // start clean

        $post = Post::factory()->published()->create();

        // Warm the cache
        Cache::put("post:slug:{$post->slug}", $post, 3600);
        $this->assertTrue(Cache::has("post:slug:{$post->slug}"));

        // Update the post — observer should bust the cache
        $post->update(['title' => 'New Title']);

        // Cache should be gone
        $this->assertFalse(Cache::has("post:slug:{$post->slug}"));
    }

    public function test_cache_returns_same_result_as_db(): void
    {
        $post = Post::factory()->published()->create();

        $cacheService = app(CacheService::class);

        // First call — cache miss, hits DB
        $fromCache = $cacheService->getLatestPosts(1);

        // Second call — cache hit
        $fromCacheAgain = $cacheService->getLatestPosts(1);

        // Both should be identical
        $this->assertEquals(
            $fromCache->first()->id,
            $fromCacheAgain->first()->id
        );
    }
}
