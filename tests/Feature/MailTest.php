<?php

namespace Tests\Feature;

use App\Jobs\SendWeeklyDigestEmail;
use App\Jobs\SendWelcomeEmail;
use App\Mail\WeeklyDigestMail;
use App\Mail\WelcomeMail;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailTest extends TestCase
{
    use RefreshDatabase;

    // --Seam 2: the job sends the right mail ---------------
    public function test_the_welcome_job_sends_the_welcome_email(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        (new SendWelcomeEmail($user))->handle(); // run the job body directly

        Mail::assertSent(WelcomeMail::class, fn (WelcomeMail $mail) => $mail->hasTo($user->email) && $mail->user->is($user)
        );

        Mail::assertSent(WelcomeMail::class, 1); // exactly once
    }

    public function test_the_welcome_job_does_nothing_if_the_user_was_deleted(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $job = new SendWelcomeEmail($user); // Queued while the user existed

        $user->delete();    // delete before the worker got to it
        $job->handle();

        Mail::assertNothingSent();
    }

    public function test_the_digest_goes_to_opted_is_users(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        (new SendWeeklyDigestEmail($user))->handle();

        Mail::assertSent(WeeklyDigestMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_the_digest_skips_users_who_opted_out(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $user->profile->update(['email_notifications' => false]);

        (new SendWeeklyDigestEmail($user))->handle();
        Mail::assertNothingSent();
    }

    public function test_the_digest_skips_unverified_users(): void
    {
        Mail::fake();
        (new SendWeeklyDigestEmail(User::factory()->unverified()->create()))->handle();
        Mail::assertNothingSent();
    }

    // --Seam 2b: the template really render-----------------
    // Mail::fake() never renders a template. a broken view sails straight
    // through every test above, so render each mailable once, for real

    public function test_the_welcome_email_renders(): void
    {
        $user = User::factory()->create(['name' => 'Jane Tester']);

        $mailable = new WelcomeMail($user);

        $mailable->assertHasSubject('Welcome to '.config('app.name').'!');
        $mailable->assertSeeInHtml('Jane Tester');
        $mailable->assertSeeInHtml(route('dashboard'));
    }

    public function test_the_digest_renders_this_weeks_posts(): void
    {
        // Set the date explicitly: the factory picks a random one in the past year
        $recent = Post::factory()->published()->create([
            'title' => 'Fresh post for the digest',
            'published_at' => now()->subDays(2),
        ]);
        $old = Post::factory()->published()->create([
            'title' => 'Ancient post from last year',
            'published_at' => now()->subYear(),
        ]);

        $mailable = new WeeklyDigestMail(User::factory()->create());
        $mailable->assertSeeInHtml($recent->title);
        $mailable->assertDontSeeInHtml($old->title);

    }
}
