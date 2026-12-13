<?php

use PHPUnit\Framework\TestCase;

class NotificationTest extends TestCase
{
    public function test_author_notified_when_someone_comments(): void
    {
        Notification::fake(); // intercept all notifications

        $author = User::factory()->create();
        $visitor = USer::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->actingAs($visitor)
            ->post("/posts/{$post->slug}/comments", [
                'body' => 'Great post! Really helped me understand the concept.',
            ]);

        // Assert the author was notified
        Notification::assertSentTo(
            $author,
            CommentPostedNotification::class,
            function ($notifcation) use ($post) {
                return $notifcation->post->id === $post->id;
            }
        );
    }

    public function test_author_not_notified_for_own_comment(): void
    {
        Notification::fake(); // intercept all notifications

        $author = User::factory()->create();
        $post = Post::factory()->published()->for($author, 'author')->create();

        $this->actingAs($visitor)
            ->post("/posts/{$post->slug}/comments", [
                'body' => 'Adding more context to my own post here.',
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
