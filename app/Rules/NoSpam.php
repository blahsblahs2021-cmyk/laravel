<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoSpam implements ValidationRule
{
    private array $spamPatterns = [
        '/\b(viagra|cialis|casino|poker)\b/i',
        '/\b(make money fast|earn \$\d+)\b/i',
        '/\b(click here|buy now|limited offer)\b/i',
        '/https?:\/\/[^\s]+\.(xyz|tk|ml|ga|cf)\b/i', // suspicious TLDs
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ($this->spamPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                $fail("The {$attribute} appears to contain spam content.");

                return;
            }
        }
    }
}
