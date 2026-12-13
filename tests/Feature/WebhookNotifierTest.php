<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Services\WebhookNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class WebhookNotifierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.webhook.url' => 'http://hooks.example.test/blog']);
    }

    public function test_it_post_the_event_to_the_webhook(): void
    {
        Http::fake(['hooks.example.test/*' => Http::response(['ok' => true], 200)]);
        $post = Post::factory()->published()->create();

        $this->assertTrue(app(WebhookNotifier::class)->postPublished($post));

        Http::assertSent(fn (Request $request) => $request->url() === 'http://hooks.example.test/blog'
            && $request['event'] === 'post.published'
            && $request['title'] === $post->title
        );
    }

    public function test_it_retries_after_a_server_error(): void
    {
        Sleep::fake();                                    // do not really wait between attempts
        Http::fake(['hooks.example.test/*' => Http::sequence()
            ->push('boom', 500)                           // first attempt fails
            ->push(['ok' => true], 200)]);                // second succeeds

        $this->assertTrue(app(WebhookNotifier::class)->postPublished(Post::factory()->published()->create()));

        Http::assertSentCount(2);
    }

    public function test_it_reports_failure_when_every_attempt_fails(): void
    {
        Sleep::fake();
        Http::fake(['hooks.example.test/*' => Http::response('down', 503)]);
        $this->assertFalse(app(WebhookNotifier::class)->postPublished(Post::factory()->published()->create()));
    }

    public function test_it_does_nothing_when_no_url_is_configured(): void
    {
        config(['services.webhook.url' => null]);
        Http::fake();
        $this->assertFalse(app(WebhookNotifier::class)->postPublished(Post::factory()->published()->create()));
        Http::assertNothingSent();
    }
}
