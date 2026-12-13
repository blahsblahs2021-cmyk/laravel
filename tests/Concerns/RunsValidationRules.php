<?php

// tests/Concerns/RunsValidationRules.php

namespace Tests\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

trait RunsValidationRules
{
    /** @return list<string> every failure message the rule produced */
    protected function failuresFor(ValidationRule $rule, mixed $value, string $attribute = 'field'): array
    {
        $messages = [];

        $rule->validate($attribute, $value, function (string $message) use (&$messages) {
            $messages[] = $message;
        });

        return $messages;
    }
}
