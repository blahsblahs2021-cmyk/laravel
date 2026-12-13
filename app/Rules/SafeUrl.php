<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeUrl implements ValidationRule
{
    private array $blockedDomains = [
        'malware-site.com',
        'phishing-example.net',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return; // nullable — let the nullable rule handle empty
        }

        // Must be a valid URL
        if (! filter_var($value, FILTER_VALIDATE_URL)) {
            $fail("The {$attribute} must be a valid URL.");

            return;
        }

        // Extract host
        // app/Rules/SafeUrl.php, replace the host handling and the loop

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);          // remove the PREFIX, not a set of characters

        foreach ($this->blockedDomains as $blocked) {
            // The domain itself, or a real subdomain (note the dot)
            if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                $fail("The {$attribute} points to a blocked domain.");

                return;
            }
        }
        /*$host = parse_url($value, PHP_URL_HOST);
        $host = strtolower(ltrim($host ?? '', 'www.'));

        foreach ($this->blockedDomains as $blocked) {
            if (str_ends_with($host, $blocked)) {
                $fail("The {$attribute} points to a blocked domain.");
                return;
            }
        }*/

        // Block IP addresses as URLs
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $fail("The {$attribute} cannot be an IP address.");
        }
    }
}
