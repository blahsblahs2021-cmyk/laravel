<?php

namespace Tests\Feature;

use App\Events\CommentPosted;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_scheduled_post_appears_when_its_time_comes(): void
    {
        Post::factory()->published()->create([
            'title' => 'Scheduled for tomorrow',
            'published_at' => now()->addDay(),
        ]);
        Post::factory()->published()->create(['published_at' => now()->subDay()]);   // a second row

        $this->get('/posts')->assertDontSee('Scheduled for tomorrow');

        $this->travel(2)->days();

        $this->get('/posts')->assertSee('Scheduled for tomorrow');
    }

    public function test_a_verification_link_expires_after_an_hour(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->travel(61)->minutes();
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    // only if you added the 5-comments-per-minute limit from lesson 5.3
    public function test_the_comment_rate_limit_resets_after_a_minute(): void
    {
        Event::fake([CommentPosted::class]);    // we are testing the limit, not the notifications

        $this->signIn();
        $post = Post::factory()->published()->create();

        foreach (range(1, 5) as $i) {
            $this->post("/posts/{$post->slug}/comments", ['body' => "Comment number {$i}."])
                ->assertSessionHasNoErrors();
        }

        $this->post("/posts/{$post->slug}/comments", ['body' => 'One too many'])
            ->assertSessionHasErrors('body');

        $this->assertSame(5, $post->comments()->count());

        $this->travel(61)->seconds();

        $this->post("/posts/{$post->slug}/comments", ['body' => 'Back again'])
            ->assertSessionHasNoErrors();

        $this->assertSame(6, $post->comments()->count());
    }
}
