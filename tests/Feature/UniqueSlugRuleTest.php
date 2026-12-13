<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Rules\UniqueSlug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RunsValidationRules;
use Tests\TestCase;

class UniqueSlugRuleTest extends TestCase
{
    use RefreshDatabase;
    use RunsValidationRules;

    public function test_a_title_whose_slug_is_taken_is_rejected(): void
    {
        Post::factory()->create(['title' => 'Hello World', 'slug' => 'hello-world']);
        // Different punctuation and casing, same slug
        $this->assertCount(1, $this->failuresFor(new UniqueSlug, 'Hello, World', 'title'));
    }

    public function test_the_post_being_edited_is_ignored(): void
    {
        $post = Post::factory()->create(['title' => 'Hello World', 'slug' => 'hello-world']);
        $this->assertSame([], $this->failuresFor(new UniqueSlug($post->id), 'Hello World', 'title'));
    }

    public function test_a_fresh_title_passes(): void
    {
        $this->assertSame([], $this->failuresFor(new UniqueSlug, 'Something Brand New', 'title'));
    }
}
