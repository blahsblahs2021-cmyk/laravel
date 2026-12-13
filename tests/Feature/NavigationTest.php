<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_area_is_for_admins_only(): void
    {
        $this->get('/admin')->assertRedirect(route('login')); // guest

        $this->signIn();
        $this->get('/admin')->assertForbidden(); // regular user

        $this->signIn(User::factory()->admin()->create()); // switch user mid-test
        $this->get('/admin')->assertOk();
    }

    public function test_the_admin_link_is_only_shown_to_admins(): void
    {
        $this->signIn(User::factory()->admin()->create());
        $this->get('/')->assertSee(route('admin.dashboard'), false);

        $this->signIn();
        $this->get('/')->assertDontSee(route('admin.dashboard'), false);
    }

    public function test_the_edit_link_is_only_shown_to_people_who_can_edit(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();
        $editUrl = route('posts.edit', $post);

        $this->get("/posts/{$post->slug}")->assertDontSee($editUrl, false); // guest

        $this->signIn(); // stranger user
        $this->get("/posts/{$post->slug}")->assertDontSee($editUrl, false);

        $this->signIn($author); // author
        $this->get("/posts/{$post->slug}")->assertSee($editUrl, false);
    }

    public function test_guests_see_a_sign_in_prompt_instead_of_the_comment_form(): void
    {
        $post = Post::factory()->published()->create(['allow_comments' => true]);

        $this->get("/posts/{$post->slug}")
            ->assertSee('to join the conversation')
            ->assertDontSee('Post comment');

        $this->signIn();
        $this->get("/posts/{$post->slug}")
            ->assertSee('Post comment')
            ->assertDontSee('to join the conversation');
    }

    // A blade component on its own--------------------
    public function test_the_like_button_links_guests_to_login(): void
    {
        $this->blade('<x-like-button action="/like" :liked="false" :count="7"/>')
            ->assertSee(route('login'), false)
            ->assertSee('7');
    }

    public function test_the_like_button_interactive_for_numbers(): void
    {
        $this->signIn();
        $this->blade('<x-like-button action="/like" :like="true" :count="7" />')
            ->assertSee('toggle()', false)
            ->assertDontSee(route('login'), false);
    }
}
