<?php

namespace App\Rules;

use Closure;
// Note: DataAwareRule gives the rule access to ALL form data
use Illuminate\Contracts\Validation\DataAwareRule;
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
        if (! $value || $value === '0') {
            $fail("You must accept the {$attribute} to continue.");
        }
    }
}
