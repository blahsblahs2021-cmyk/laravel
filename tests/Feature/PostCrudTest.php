<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostCrudTest extends TestCase
{
    use RefreshDatabase;

    // Creating----------------
    public function test_guest_is_redirected_to_login_from_the_create_page(): void
    {
        $this->withoutVite();
        $this->post('/posts')->assertRedirect(route('login'));
    }

    public function test_a_user_can_create_a_draft(): void
    {
        $user = $this->signIn();
        $category = Category::factory()->create();

        $response = $this->post('/posts', [
            'title' => 'My first post about testing in Laravel',
            // 75 words: our WordCount rule requires at least 50
            'body' => str_repeat('testing is worth the effort ', 15),
            'category_id' => $category->id,
            'status' => 'draft',
        ]);

        $post = Post::firstOrFail();
        $response->assertRedirect(route('posts.show', $post));

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'user_id' => $user->id,   // set by the server, never trusted from the form
            'title' => 'My first post about testing in Laravel',
            'status' => 'draft',
        ]);

        $this->assertNull($post->published_at);
    }

    public function test_an_empty_form_is_rejected_with_errors(): void
    {
        $this->signIn();
        $this->post('/posts', [])
            ->assertSessionHasErrors(['title', 'body', 'category_id']);

        $this->assertDatabaseCount('posts', 0);
    }

    // Viewing---------------------
    public function test_anyone_can_read_a_published_post(): void
    {
        $this->withoutVite();
        $post = Post::factory()->published()->create();

        // This renders the whole blade page, so it doubles as a smoke test for the view
        $this->get("/posts/{$post->slug}")
            ->assertOk()
            ->assertSee($post->ttile);
    }

    public function test_a_draft_is_hidden_from_everyone_but_its_author(): void
    {
        $this->withoutVite();

        $author = User::factory()->create();

        $draft = Post::factory()
            ->draft()
            ->for($author, 'author')
            ->create();

        // Guest cannot see draft
        $this->get(route('posts.show', $draft))
            ->assertNotFound();

        // Another authenticated user cannot see draft
        $this->signIn();

        $this->get(route('posts.show', $draft))
            ->assertNotFound();

        // Author can see their own draft
        $this->actingAs($author);

        $this->get(route('posts.show', $draft))
            ->assertOk();
    }

    // --Editing-------------------------------
    public function test_you_cannot_edit_someone_elses_post(): void
    {
        $this->withoutVite();
        $post = Post::factory()->published()->create();

        $this->signIn();

        $this->get("/posts/{$post->slug}/edit")->assertForbidden();
        $this->patch("/posts/{$post->slug}", ['title' => 'Hijacked'])->assertForbidden();
    }

    public function test_an_admin_can_edit_anyones_post(): void
    {
        $this->withoutVite();
        $post = Post::factory()->published()->create();
        $this->signIn(User::factory()->admin()->create());
        $this->get("/posts/{$post->slug}/edit")->assertOk();
    }

    public function test_an_author_can_update_their_own_post(): void
    {
        $author = $this->signIn();
        $post = Post::factory()->draft()->for($author, 'author')->create();

        $this->patch("/posts/{$post->slug}", [
            'title' => 'A completely new title for this post',
            'body' => $post->body,
            'category_id' => $post->category_id,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'A completely new title for this post',
        ]);
    }

    // Deleting----------------------------
    public function test_an_author_can_delete_their_own_post(): void
    {
        $author = $this->signIn();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->delete("/posts/{$post->slug}")
            ->assertRedirect(route('posts.index'));

        $this->assertSoftDeleted($post); // Post uses SoftDeletes: the row is still there
    }

    public function test_you_cannot_delete_someone_elses_post(): void
    {
        $this->withoutVite();
        $post = Post::factory()->published()->create();

        $this->signIn();
        $this->delete("/posts/{$post->slug}")->assertForbidden();
        $this->assertNotSoftDeleted($post);
    }
}
