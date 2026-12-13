<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class PublishablePost implements DataAwareRule, ValidationRule
{
    // Laravel sets this before calling validate()
    private array $data = [];

    // Required by DataAwareRule
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // $value = the body field
        // $this->data = all form fields

        if (($this->data['status'] ?? 'draft') !== 'published') {
            return; // only validate body length when publishing
        }

        $wordCount = str_word_count(strip_tags($value));

        if ($wordCount < 200) {
            $fail("Published posts must contain at least 200 words. You have {$wordCount}.");
        }
    }
}
