<?php

use App\Models\User;
use App\Models\Post;
use App\Models\Comment;
use App\Notifications\CommentPostedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase; 

    public function test_author_notified_when_someone_comments(): void
    {
        config(['queue.default' => 'sync']);
        Notification::fake();

        $author = User::factory()->create();
        $visitor = User::factory()->editor()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $response = $this->actingAs($visitor)
            ->post("/posts/{$post->slug}/comments", [
                'body' => 'Great post! Really helped me understand the concept.',
            ]);

        $response->assertRedirect(route('posts.show', $post).'#comments');
        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $visitor->id,
            'is_approved' => true,
        ]);
        Notification::assertSentTo($author, CommentPostedNotification::class);
    }

    public function test_author_not_notified_for_own_comment(): void
    {
        config(['queue.default' => 'sync']);
        Notification::fake(); // intercept all notifications

        $author = User::factory()->editor()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $response = $this->actingAs($author)
            ->post("/posts/{$post->slug}/comments", [
                'body' => 'Adding more context to my own post here.',
            ]);

        $response->assertRedirect(route('posts.show', $post).'#comments');
        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $author->id,
            'is_approved' => true,
        ]);
        Notification::assertNotSentTo($author, CommentPostedNotification::class);
    }

    public function test_notification_respects_email_preference(): void
    {
        Notification::fake(); // intercept all notifications

        $user = User::factory()->create();
        $user->profile()->update(['email_notifications' => false]);
        $user->load('profile');

        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->for($post)->create();

        $user->notify(new CommentPostedNotification(
            $comment->load('author'),
            $post
        ));

        // Assert the author was notified
        Notification::assertSentTo(
            $user,
            CommentPostedNotification::class,
            fn ($n, $channels) => in_array('database', $channels)
                                && ! in_array('mail', $channels)
        );
    }
}
