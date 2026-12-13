<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public static function publicPages(): array
    {
        return [
            'home' => ['/'],
            'posts.index' => ['/posts'],
            'search' => ['/search?q=Laravel'],
            'login' => ['/login'],
            'register' => ['/register'],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_render_for_guests(string $uri): void
    {
        $this->seedContent();
        $this->get($uri)->assertOk();
    }

    public static function memberPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'bookmarks' => ['/bookmarks'],
            'edit profile' => ['/profile/edit'],
            'write a post' => ['/posts/create'],
        ];
    }

    #[DataProvider('memberPages')]
    public function test_member_pages_render(string $uri): void
    {
        $user = $this->signIn();
        $this->seedContent();
        AppNotification::factory(3)->create(['user_id' => $user->id]); // fill the side bar
        $this->get($uri)->assertOk();
    }

    public function test_a_single_post_page_renders_with_comments_and_tags(): void
    {
        $this->seedContent();
        $post = Post::firstOrFail();
        $this->signIn();
        $this->get("/posts/{$post->slug}")->assertOk()->assertSee($post->title);
    }

    // At least THREE posts: lazy-loading prevention only fires on multi-row results (7.1)
    private function seedContent(): void
    {
        $tags = Tag::factory(3)->create();
        Post::factory(3)->published()->create()->each(function (Post $post) use ($tags) {
            $post->tags()->attach($tags->random(2));
            Comment::factory(2)->for($post)->create();
        });
    }
}
