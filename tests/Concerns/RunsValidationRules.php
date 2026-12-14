<?php

// tests/Concerns/RunsValidationRules.php

namespace Tests\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Translation\Translator;

trait RunsValidationRules
{
    /** @return list<string> every failure message the rule produced */
    protected function failuresFor(ValidationRule $rule, mixed $value, string $attribute = 'field'): array
    {
        $messages = [];
        $translator = new Translator(new ArrayLoader, 'en');

        $rule->validate($attribute, $value, function (string $message) use (&$messages, $translator): PotentiallyTranslatedString {
            $messages[] = $message;

            return new PotentiallyTranslatedString($message, $translator);
        });

        return $messages;
    }
}
