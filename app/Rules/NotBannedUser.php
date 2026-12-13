<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\PotentiallyTranslatedString;

class NotBannedUser implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Check if the email domain is blocked
        $domain = substr(strrchr($value, '@'), 1);

        $blockedDomains = ['tempmail.com', 'throwaway.email', 'mailinator.com'];

        if (in_array(strtolower($domain), $blockedDomains)) {
            $fail('Temporary email addresses are not allowed.');

            return;
        }

        // Check if this email is in a banned list
        $isBanned = DB::table('banned_users')
            ->where('email', strtolower($value))
            ->exists();

        if ($isBanned) {
            // Vague message — don't reveal whether it's banned
            $fail('This email address cannot be used to register.');
        }
    }
}
