<?php

namespace Tests\Feature;

use App\Http\Resources\V1\PostResource;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_index_has_a_stable_public_shape(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        Post::factory(3)->published()->create();

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'title', 'slug', 'excerpt', 'cover_image', 'status', 'is_featured',
                    'reading_time', 'views_count', 'likes_count', 'comments_count',
                    'published_at', 'url',
                    'author' => ['id', 'name', 'username', 'avatar'],
                    'category' => ['id', 'name', 'slug'],
                    'tags',
                ]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonMissingPath('data.0.body')              // lists don't carry the body
            ->assertJsonMissingPath('data.0.author.email');     // whitelist, not blacklist
    }

    // this test is what makes whenLoaded() safe: it proves the resource omits keys
    // instead of lazyloading them
    public function test_unloaded_relations_are_omitted(): void
    {
        $post = Post::factory()->published()->create();   // nothing eager loaded

        $data = (new PostResource($post))->resolve();

        $this->assertArrayNotHasKey('author', $data);
        $this->assertArrayNotHasKey('tags', $data);
        $this->assertArrayNotHasKey('comments_count', $data);
    }

    public function test_query_count_does_not_grow_with_the_number_of_posts(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        Post::factory(2)->published()->create();

        DB::enableQueryLog();
        $this->getJson('/api/v1/posts')->assertOk();
        $small = count(DB::getQueryLog());

        Post::factory(10)->published()->create();
        DB::flushQueryLog();
        $this->getJson('/api/v1/posts')->assertOk();
        $large = count(DB::getQueryLog());

        $this->assertSame($small, $large);
    }

    public function test_show_includes_the_body_and_respects_the_policy(): void
    {
        $post = Post::factory()->published()->create();
        $draft = Post::factory()->draft()->create();

        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->getJson("/api/v1/posts/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $post->slug)
            ->assertJsonPath('data.body', $post->body);

        $this->getJson("/api/v1/posts/{$draft->slug}")->assertForbidden();
    }

    public function test_write_endpoints_require_the_write_ability(): void
    {
        $payload = [
            'title' => 'A brand new API post',
            'body' => str_repeat('word ', 20),
            'category_id' => Category::factory()->create()->id,
        ];

        Sanctum::actingAs(User::factory()->create(), ['posts:read']);
        $this->postJson('/api/v1/posts', $payload)->assertForbidden();

        Sanctum::actingAs(User::factory()->create(), ['posts:write']);
        $this->postJson('/api/v1/posts', $payload)
            ->assertCreated()                                   // 201 from wasRecentlyCreated
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_read_only_token_cannot_update_or_delete(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        Sanctum::actingAs($author, ['posts:read']);

        $this->patchJson("/api/v1/posts/{$post->slug}", ['title' => 'Changed'])->assertForbidden();
        $this->deleteJson("/api/v1/posts/{$post->slug}")->assertForbidden();
    }

    public function test_search_returns_only_published_matches(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        Post::factory()->published()->create(['title' => 'Mastering Eloquent']);
        Post::factory()->draft()->create(['title' => 'Draft about Eloquent']);
        Post::factory()->published()->create(['title' => 'Something else']);

        $this->getJson('/api/v1/posts?q=Eloquent')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Mastering Eloquent');
    }

    public function test_email_is_exposed_on_me_but_never_on_public_profiles(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/me')->assertJsonPath('data.email', $user->email);

        $this->getJson("/api/v1/users/{$other->profile->username}")
            ->assertOk()
            ->assertJsonMissingPath('data.email');
    }

    public function test_errors_are_json_even_without_an_accept_header(): void
    {
        // No token and no Accept: application/json
        $this->withHeaders(['Accept' => 'text/html'])
            ->get('/api/v1/posts')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->withHeaders(['Accept' => 'text/html'])
            ->post('/api/v1/posts', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'body', 'category_id']);
    }
}
