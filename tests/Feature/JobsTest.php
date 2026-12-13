<?php

namespace Tests\Feature;

use App\Jobs\NotifyFollowers;
use App\Jobs\SendWelcomeEmail;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostPublishedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobsTest extends TestCase
{
    use RefreshDatabase;

    // Seam 1: the code asks for the job--------------------
    public function test_registration_dispatches_the_welcome_email_job(): void
    {
        Bus::fake();

        $this->post('/register', [
            'name' => 'Jane Tester',
            'email' => 'jane@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        Bus::assertDispatched(SendWelcomeEmail::class, fn (SendWelcomeEmail $job) => $job->user->is($user));
        Bus::assertDispatchedTimes(SendWelcomeEmail::class, 1);
    }

    public function test_the_welcome_job_goes_on_the_emails_queue(): void
    {
        Queue::fake();
        SendWelcomeEmail::dispatch(User::factory()->create());
        Queue::assertPushedOn('emails', SendWelcomeEmail::class);
    }

    // Seam 2: the job does the right thing-----------------
    public function test_publishing_notifies_only_the_authors_followers(): void
    {
        Notification::fake();

        $author = User::factory()->create(['is_active' => true]);
        $follower = User::factory()->create(['is_active' => true]);
        $stranger = User::factory()->create(['is_active' => true]);
        $follower->toggleFollow($author->id);

        $post = Post::factory()->published()->for($author, 'author')->create();

        (new NotifyFollowers($post))->handle();

        Notification::assertSentTo($follower, PostPublishedNotification::class);
        Notification::assertNotSentTo($stranger, PostPublishedNotification::class);
        Notification::assertNotSentTo($author, PostPublishedNotification::class);
    }

    public function test_a_draft_notfies_nobody(): void
    {
        Notification::fake();

        $author = User::factory()->create();
        $follower = User::factory()->create();
        $follower->toggleFollow($author->id);
        $draft = Post::factory()->draft()->for($author, 'author')->create();

        (new NotifyFollowers($draft))->handle();

        Notification::assertNothingSent();
    }
}
