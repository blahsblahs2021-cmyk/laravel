<?php

namespace Tests\Unit\Rules;

use App\Rules\NoSpam;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Concerns\RunsValidationRules;

class NoSpamTest extends TestCase
{
    use RunsValidationRules;

    public static function spam(): array
    {
        return [
            'casino' => ['Visit our casino today and win big'],
            'shouting' => ['CASINO BONUS INSIDE'],
            'click here' => ['Click here to claim your prize'],
            'buy now' => ['Great deal, buy now while stocks last'],
            'sketchy TLD link' => ['free chips at https://wins.xyz/now'],
        ];
    }

    #[DataProvider('spam')]
    public function test_it_flags_spam(string $text): void
    {
        $this->assertCount(1, $this->failuresFor(new NoSpam, $text, 'body'));
    }

    public static function clean(): array
    {
        return [
            'plain prose' => ['a calm walkthrough of Laravel queue and failed jobs.'],
            'a normal link' => ['See https://laravel.com/docs for the details.'],
            'empty' => [''],
        ];
    }

    #[DataProvider('clean')]
    public function test_it_lets_normal_text_through(string $text): void
    {
        $this->assertSame([], $this->failuresFor(new NoSpam, $text, 'body'));
    }

    // A "characterization" test: it records what the code does TODAY, including a
    // limitation. If you improve the rule later, this test fails and forces you to
    // update it on purpose instead of changing behavior by accident
    public function test_known_limitation_a_film_title_is_flagged(): void
    {
        $this->assertCount(1, $this->failuresFor(new NoSpam, 'Review of the film Casino Royale', 'body'));
    }
}
