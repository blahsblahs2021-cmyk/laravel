<?php

use App\Jobs\CleanupOldNotifications;
use App\Jobs\NotifyFollowers;
use App\Jobs\SendWelcomeEmail;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_email_dispatched_on_register(): void
    {
        // Fake the queue - no jobs actually run
        Queue::fake();
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));

        // Assert the job was pushed to the queue
        Queue::assertPushed(SendWelcomeEmail::class, function ($job) {
            return $job->user->email === 'test@example.com';
        });

        // Assert it was pushed exactly once
        Queue::assertPushedTimes(SendWelcomeEmail::class, 1);
    }

    public function test_notify_followers_dispatched_on_publish(): void
    {
        // Fake the queue - no jobs actually run
        Queue::fake();

        $user = User::factory()->editor()->create();
        $post = Post::factory()->draft()->for($user, 'author')->create();

        $this->actingAs($user)
            ->patch("/posts/{$post->slug}", [
                'title' => $post->title,
                'body' => $post->body,
                'category_id' => $post->category_id,
                'status' => 'published',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        /*Queue::assertPushed(NotifyFollowers::class, function($job) use($post){
            return $job->post->id === $post->id;
        });*/
        $post->refresh();

        /*dd([
            'status' => $post->status,
            'status_value' => $post->status->value,
            'published_at' => $post->published_at,
            'is_published' => $post->is_published,
        ]);*/

        // Verify that publishing actually happened.
        $this->assertTrue($post->is_published);

        // Verify that the job was queued.
        Queue::assertPushed(NotifyFollowers::class);
    }

    public function test_nothing_queued_when_staying_draft(): void
    {
        // Fake the queue - no jobs actually run
        Queue::fake();

        $post = Post::factory()->draft()->create();
        $this->actingAs($post->author)
            ->patch("/posts/{$post->slug}", [
                'title' => 'New Title',
                'body' => $post->body,
                'category_id' => $post->category_id,
                'status' => 'draft',
            ]);
        Queue::assertNotPushed(NotifyFollowers::class);
    }

    // Test the job itself runs correctly
    /*public function test_cleanup_job_deletes_old_notifications():void{



        //Create old read notifications
        $old = Notification::factory(5)->create([
            'read_at'   => now()->subDays(40),
            'created_at'=> now()->subDays(40),
        ]);

        //Create recent notifications - should not be deleted
        $recent = Notification::factory(5)->create([
            'read_at'   => now()->subDays(5),
            'created_at'=> now()->subDays(5),
        ]);

        //Run the job synchronously in the test
        (new CleanupOldNotifications(30))->handle();

        $this->assertDatabaseMissing('notifications', ['id'=> $old->first()->id]);
        $this->assertDatabaseHas('notifications', ['id'=> $recent->first()->id]);

    }*/

    public function test_cleanup_job_deletes_old_notifications(): void
    {
        $user = User::factory()->create();

        // 1. Old read notification (should be deleted)
        $oldNotification = Notification::notify(
            $user,
            'comment',
            'New comment',
            'Someone commented on your post.'
        );

        $oldNotification->update([
            'read_at' => now()->subDays(40),
        ]);

        $oldNotification->created_at = now()->subDays(40);
        $oldNotification->save();

        // 2. Recent read notification (should remain)
        $recentNotification = Notification::notify(
            $user,
            'like',
            'New like',
            'Someone liked your post.'
        );

        $recentNotification->update([
            'read_at' => now()->subDays(5),
        ]);

        // 3. Old unread notification (should remain)
        $unreadNotification = Notification::notify(
            $user,
            'follow',
            'New follower',
            'Someone followed you.'
        );

        $unreadNotification->created_at = now()->subDays(60);
        $unreadNotification->save();

        // Execute the job
        (new CleanupOldNotifications)->handle();

        // Assertions
        $this->assertDatabaseMissing('notifications', [
            'id' => $oldNotification->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $recentNotification->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $unreadNotification->id,
        ]);
    }
}
