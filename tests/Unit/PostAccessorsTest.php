<?php

namespace Tests\Unit;

use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostAccessorsTest extends TestCase
{
    public static function publishedStates(): array
    {
        // Providers run before the app exists, so they can't call now().
        // Pass an offset string and build the date inside the test
        return [
            'published, in the past' => [PostStatus::Published,  '-1 day', true],
            'published, in the future' => [PostStatus::Published,  '+1 day', false],
            'published, no date' => [PostStatus::Published,   null,     false],
            'draft, in the past' => [PostStatus::Draft,      '-1 day', false],
        ];
    }

    #[DataProvider('publishedStates')]
    public function test_is_published_needs_the_status_and_a_past_date(
        PostStatus $status,
        ?string $offset,
        bool $expected
    ): void {
        $post = new Post([
            'status' => $status,
            'published_at' => $offset ? now()->modify($offset) : null,
        ]);
        $this->assertSame($expected, $post->is_published);
    }

    public function test_the_reading_time_label(): void
    {
        $this->assertSame('7 min read', (new Post(['reading_time' => 7]))->reading_time_label);
    }

    public function test_the_excerpt_is_used_when_there_is_one(): void
    {
        $post = new Post(['excerpt' => 'A short summary', 'body' => '<p>The body</p>']);

        $this->assertSame('A short summary', $post->excerpt_or_body);
    }

    public function test_the_body_strippled_and_truncated_when_there_is_no_excerpt(): void
    {
        $post = new Post(['body' => '<p>'.str_repeat('word ', 100).'</p>']);
        $text = $post->excerpt_or_body;
        $this->assertStringNotContainsString('<p>', $text);
        $this->assertStringEndsWith('...', $text);
        $this->assertLessThanOrEqual(203, mb_strlen($text));
    }

    public function test_a_comment_with_a_parent_is_a_reply(): void
    {
        $this->assertTrue((new Comment(['parent_id' => 5]))->is_reply);
        $this->assertFalse((new Comment(['parent_id' => null]))->is_reply);
    }
}
