<?php

// tests/Feature/PostSanitizingTest.php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostSanitizingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dangerous_html_is_stripped_from_post_bodies(): void
    {
        $this->signIn();

        $this->post('/posts', [
            'title'       => 'A post with a nasty body',
            'body'        => '<p>' . str_repeat('perfectly safe words here ', 20) . '</p>'
                           . '<script>alert(1)</script>'
                           . '<img src="x" onerror="alert(2)">'
                           . '<a href="javascript:alert(3)">tap me</a>',
            'category_id' => Category::factory()->create()->id,
            'status'      => 'draft',
        ])->assertSessionHasNoErrors();

        $body = Post::firstOrFail()->body;

        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringContainsString('perfectly safe words here', $body);   // real content survives
    }

    public function test_formatting_that_authors_need_is_kept(): void
    {
        $post = Post::factory()->create([
            'body' => '<h2>Title</h2><p>Some <strong>bold</strong> and <a href="https://laravel.com">a link</a>.</p><pre><code>echo 1;</code></pre>',
        ]);

        $this->assertStringContainsString('<h2>', $post->body);
        $this->assertStringContainsString('<strong>', $post->body);
        $this->assertStringContainsString('href="https://laravel.com"', $post->body);
        $this->assertStringContainsString('<pre>', $post->body);
    }
}