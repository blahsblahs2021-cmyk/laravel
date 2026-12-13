<?php

namespace Tests\Feature;

use App\Events\CommentPosted;
use App\Events\PostPublished;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_a_draft_fires_post_published_exactly_once(): void
    {
        Event::fake([PostPublished::class]);
        $author = $this->signIn();
        $author->forceFill(['role' => 'editor'])->save();
        $post = Post::factory()->draft()->for($author, 'author')->create();

        $this->patch("/posts/{$post->slug}", [
            'title' => $post->title,
            'body' => $post->body,
            'category_id' => $post->category_id,
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        // if this reports 2: you dispatch in the controller AND in PostObserver.
        // keep the observer and delete the controller line.
        Event::assertDispatchedTimes(PostPublished::class, 1);
        Event::assertDispatched(PostPublished::class, fn (PostPublished $e) => $e->post->is($post));
    }

    public function test_edition_an_already_published_post_does_not_fire_it_again(): void
    {
        Event::fake([PostPublished::class]);
        $author = $this->signIn();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->patch("/posts/{$post->slug}", [
            'title' => 'A better title for this post',
            'body' => $post->body,
            'category_id' => $post->category_id,
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        Event::assertNotDispatched(PostPublished::class);
    }

    public function test_a_draft_save_fires_nothing(): void
    {
        Event::fake([PostPublished::class]);

        $author = $this->signIn();
        $post = Post::factory()->draft()->for($author, 'author')->create();

        $this->patch("/posts/{$post->slug}", [
            'title' => 'Still a draft',
            'body' => $post->body,
            'category_id' => $post->category_id,
            'status' => 'draft',
        ]);

        Event::assertNotDispatched(PostPublished::class);
    }

    public function test_posting_a_comment_fires_comment_posted(): void
    {
        Event::fake([CommentPosted::class]);

        $user = $this->signIn();
        $user->forceFill(['role' => 'editor'])->save();
        $post = Post::factory()->published()->create();
        $this->post("/posts/{$post->slug}/comments", [
            'body' => 'Really helpfyl, thank you!',
        ]);

        Event::assertDispatchedTimes(CommentPosted::class, 1);
    }

    // End to end: nothing faked---------------
    // QUEUE_CONNECTION=sync means the queued listener runs inside the request,
    // so this proves the whole chain: controller -> event -> listener -> notification
    // ->our custom channel -> the notifications table

    public function test_commenting_notifies_the_author_exactly_once(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->signIn()->forceFill(['role' => 'editor'])->save();

        $this->post("/posts/{$post->slug}/comments", ['body' => 'Really helpful, thank you!'])
            ->assertSessionHasNoErrors();

        // If this reports 2: the listener is registered twice (Gotcha 2).
        // Delete the explicit Event::listen() lines from AppServiceProvider.
        $this->assertSame(
            1,
            AppNotification::where('user_id', $author->id)->where('type', 'comment')->count()
        );

    }

    public function test_commenting_on_your_own_post_notifies_nobody(): void
    {
        $author = $this->signIn();
        $author->forceFill(['role' => 'editor'])->save();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->post("/posts/{$post->slug}/comments", ['body' => 'Adding a note to my own post']);

        $this->assertSame(0, AppNotification::count());
    }
}
