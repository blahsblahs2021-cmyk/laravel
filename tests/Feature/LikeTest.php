<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_like_and_unlike_a_post(): void
    {
        $post = Post::factory()->published()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson("/posts/{$post->slug}/like")
            ->assertOk()
            ->assertJson(['liked' => true, 'count' => 1]);

        // The morph alias is stored not the class name
        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'likeable_type' => 'post',
            'likeable_id' => $post->id,
        ]);

        $this->actingAs($user)->postJson("/posts/{$post->slug}/like")
            ->assertJson(['liked' => false, 'count' => 0]);

        $this->assertDatabaseCount('likes', 0);

    }

    public function test_same_id_different_type_does_not_collide(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->for($post)->create();

        $post->toggleLike($user);
        $this->assertTrue($post->isLikedBy($user));
        $this->assertFalse($comment->isLikedBy($user)); // even if both ids were equal
    }

    public function test_author_is_notified_once_not_on_every_toggle(): void
    {
        $post = Post::factory()->published()->create();
        $liker = User::factory()->create();

        foreach (range(1, 3) as $i) { // like, unlike, like
            $this->actingAs($liker)->postJson("/posts/{$post->slug}/like");
        }

        $this->assertEquals(
            1,
            AppNotification::where('user_id', $post->user_id)->where('type', 'like')->count()
        );
    }

    public function test_liking_your_own_post_sends_no_notification(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->actingAs($author)->postJson("/posts/{$post->slug}/like");

        $this->assertEquals(0, AppNotification::where('type', 'like')->count());
    }

    public function test_cannot_like_a_draft_you_cannot_view(): void
    {
        $draft = Post::factory()->draft()->create();

        $this->actingAs(User::factory()->create())
            ->postJson("/posts/{$draft->slug}/like")
            ->assertForbidden();
    }

    public function test_guest_is_rejected(): void
    {
        $post = Post::factory()->published()->create();
        $this->postJson("/posts/{$post->slug}/like")->assertUnauthorized();
    }

    public function test_force_deleting_a_post_removes_its_likes(): void
    {
        $post = Post::factory()->published()->create();
        $post->toggleLike(User::factory()->create());

        $post->forceDelete();

        $this->assertEquals(0, Like::count());
    }

    public function test_soft_deleting_keeps_likes_so_restore_works(): void
    {
        $post = Post::factory()->published()->create();
        $post->toggleLike(User::factory()->create());

        $post->delete();
        $this->assertEquals(1, Like::count());

        $post->restore();
        $this->assertEquals(1, $post->likes()->count());
    }
}
