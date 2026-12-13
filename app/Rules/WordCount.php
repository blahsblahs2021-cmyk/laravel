<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WordCount implements ValidationRule
{
    public function __construct(
        private int $min = 0,
        private int $max = PHP_INT_MAX,
        private bool $stripHtml = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = $this->stripHtml ? strip_tags($value) : $value;
        $count = str_word_count(trim($text));

        if ($count < $this->min) {
            $fail("The {$attribute} must contain at least {$this->min} words. You have {$count}.");

            return;
        }

        if ($count > $this->max) {
            $fail("The {$attribute} must not exceed {$this->max} words. You have {$count}.");
        }
    }
}
