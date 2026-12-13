<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\CommentPostedNotification;
use App\Notifications\NewFollowerNotification;
use App\Notifications\PostLikedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    // --Faked: who gets notified? ----------------------
    public function test_following_someone_notifies_them_once(): void
    {
        Notification::fake();

        $alice = $this->signIn();
        $bob = User::factory()->create();

        $this->post("/users/{$bob->profile->username}/follow"); // follow
        $this->post("/users/{$bob->profile->username}/follow"); // unfollow

        Notification::assertSentToTimes($bob, NewFollowerNotification::class, 1);
    }

    // --Direct: what is in the notification ? -----------------
    // A fake never calls via() or toDatabase(). Call them yourself

    public function test_the_comment_notification_only_emails_users_who_want_emails(): void
    {
        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->for($post)->create()->load('author');
        $notification = new CommentPostedNotification($comment, $post);

        $user = User::factory()->create();
        $this->assertSame(['database', 'mail'], $notification->via($user)); // default mail on

        $user->profile->update(['email_notifications' => false]);
        $this->assertSame(['database'], $notification->via($user->fresh()));
    }

    public function test_the_comment_notification_has_the_right_payload(): void
    {
        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->for($post)->create()->load('author');
        $notification = new CommentPostedNotification($comment, $post);

        $data = $notification->toDatabase(User::factory()->create());

        $this->assertSame('comment', $data['type']);
        $this->assertStringContainsString($comment->author->name, $data['title']);
        $this->assertSame(route('posts.show', $post), $data['data']['post_url']);
    }

    // -- Real: the bridge to OUR notifications table----------
    // in 5.4 we replaced Laravel's database channel with our own. if that override
    // is not registered, Laravel tries to write columns we do not have.
    public function test_the_custom_database_channel_writes_to_our_table(): void
    {
        $post = Post::factory()->published()->create();
        $liker = User::factory()->create();

        $post->loadMissing('author')->author->notify(new PostLikedNotification($post, $liker));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $post->user_id,
            'type' => 'like',
            'title' => "{$liker->name} liked your post",
        ]);
    }
}
