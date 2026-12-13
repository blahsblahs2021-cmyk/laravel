<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxTagsPerPost implements ValidationRule
{
    public function __construct(
        private int $max = 5
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        if (count($value) > $this->max) {
            $fail("You can select at most {$this->max} tags.");
        }
    }
}
