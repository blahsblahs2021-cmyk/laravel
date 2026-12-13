<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_a_bookmark(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        $this->actingAs($user)->postJson("/posts/{$post->slug}/bookmark")
            ->assertOk()
            ->assertJson(['bookmarked' => true]);

        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'post_id' => $post->id]);

        $this->actingAs($user)->postJson("/posts/{$post->slug}/bookmark")
            ->assertJson(['bookmarked' => false]);

        $this->assertDatabaseCount('bookmarks', 0);

    }

    public function test_cannot_bookmark_a_draft_you_cannot_view(): void
    {
        $draft = Post::factory()->draft()->create();

        $this->actingAs(User::factory()->create())
            ->postJson("/posts/{$draft->slug}/bookmark")
            ->assertForbidden();
    }

    public function test_bookmarks_page_is_mine_only_and_newest_first(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $old = Post::factory()->published()->create(['title' => 'Older saved post']);
        $new = Post::factory()->published()->create(['title' => 'Newer saved post']);
        $other = Post::factory()->published()->create(['title' => 'Someone elses bookmark']);

        $this->travelTo(now()->subDay());
        $user->toggleBookmark($old->id);
        $this->travelBack();

        $user->toggleBookmark($new->id);
        User::factory()->create()->toggleBookmark($other->id);

        $response = $this->actingAs($user)->get('/bookmarks');

        $response->assertStatus(200)
            ->assertSeeInOrder(['Newer saved post', 'Older saved post'])
            ->assertDontSee('Someone elses bookmark');
    }

    public function test_unpublished_and_deleted_posts_are_hidden_but_not_lost(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $draft = Post::factory()->draft()->for($user, 'author')->create(['title' => 'My private draft']);
        $post = Post::factory()->published()->create(['title' => 'Soon to be deleted']);

        $user->toggleBookmark($draft->id);
        $user->toggleBookmark($post->id);

        $this->actingAs($user)->get('/bookmarks')->assertDontSee('My private draft');

        $post->delete();
        $this->actingAs($user)->get('/bookmarks')->assertDontSee('Soon to be deleted');

        $post->restore();
        $this->actingAs($user)->get('/bookmarks')->assertSee('Soon to be deleted');

    }

    public function test_user_can_save_a_note(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $user->toggleBookmark($post->id);

        $this->actingAs($user)
            ->patch("/bookmarks/{$post->slug}", ['note' => 'Read before the interview'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $user->id,
            'post_id' => $post->id,
            'note' => 'Read before the interview',
        ]);
    }

    public function test_note_is_validated_and_requires_an_existing_bookmark(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        // Not bookmarked yet: 404
        $this->actingAs($user)->patch("/bookmarks/{$post->slug}", ['note' => 'hi'])
            ->assertNotFound();

        $user->toggleBookmark($post->id);

        // Too long: validation error
        $this->actingAs($user)->patch("/bookmarks/{$post->slug}", ['note' => str_repeat('a', 501)])
            ->assertSessionHasErrors('note');
    }

    public function test_guest_is_redirected(): void
    {
        $this->withoutVite();
        $this->get('/bookmarks')->assertRedirect(route('login'));
    }

    public function test_bookmarked_ids_uses_a_single_query(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $posts = Post::factory(5)->published()->create();
        $user->toggleBookmark($posts[0]->id);
        $user->toggleBookmark($posts[3]->id);

        \DB::enableQueryLog();
        $ids = $user->bookmarkedIds($posts->pluck('id'));

        $this->assertCount(1, \DB::getQueryLog());
        $this->assertEqualsCanonicalizing([$posts[0]->id, $posts[3]->id], $ids->all());
    }
}
