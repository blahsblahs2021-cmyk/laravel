<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ImplicitRule;   // ← makes it implicit
use Illuminate\Contracts\Validation\ValidationRule;

class RequiredCheckbox implements ImplicitRule, ValidationRule
{
    // ImplicitRule = this rule runs even when the field is absent
    // Without it — if the checkbox is unchecked, the field isn't
    // in the request at all, and the rule would be silently skipped

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Checkbox sends '1' when checked, absent when unchecked
        if (! $value) {
            $fail("You must accept the {$attribute} to continue.");
        }
    }

    public function passes($attribute, $value): bool
    {
        return (bool) $value;
    }

    public function message(): string
    {
        return 'You must accept the :attribute to continue.';
    }
}
