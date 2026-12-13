<?php

namespace Tests\Unit\Rules;

use App\Rules\WordCount;
use PHPUnit\Framework\TestCase;
use Tests\Concerns\RunsValidationRules;

class WordCountTest extends TestCase
{
    use RunsValidationRules;

    public function test_too_few_words_reports_the_minimum_and_the_actual_count(): void
    {
        $messages = $this->failuresFor(new WordCount(min: 5), 'only three words', 'body');
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('at least 5', $messages[0]);
        $this->assertStringContainsString('You have 3', $messages[0]);
    }

    public function test_exactly_the_minimum_passes(): void
    {
        $this->assertSame([], $this->failuresFor(new WordCount(min: 5), 'on two three four five', 'body'));
    }

    public function test_the_maximum_is_inclusive(): void
    {
        $this->assertSame([], $this->failuresFor(new WordCount(max: 3), 'one two three', 'body'));
        $this->assertCount(1, $this->failuresFor(new WordCount(max: 3), 'one two three four', 'body'));
    }

    public function test_html_tags_are_not_counted_as_words(): void
    {
        $messages = $this->failuresFor(new WordCount(min: 4), '<p>one two</p> <p>three</p>', 'body');

        $this->assertStringContainsString('You have 3', $messages[0]);
    }
}
