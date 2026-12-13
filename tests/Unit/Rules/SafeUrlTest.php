<?php

namespace Tests\Unit\Rules;

use App\Rules\SafeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Concerns\RunsValidationRules;

class SafeUrlTest extends TestCase
{
    use RunsValidationRules;

    public function test_ordinary_urls_pass(): void
    {
        $this->assertSame([], $this->failuresFor(new SafeUrl, 'https://example.come/some/page', 'website'));
    }

    public function test_an_empty_value_is_left_to_the_nullable_rule(): void
    {
        $this->assertSame([], $this->failuresFor(new SafeUrl, '', 'website'));
    }

    public function test_non_urls_are_rejected(): void
    {
        $this->assertCount(1, $this->failuresFor(new SafeUrl, 'not a url', 'website'));
    }

    public function test_ip_addresses_are_rejected(): void
    {
        $this->assertCount(1, $this->failuresFor(new SafeUrl, 'http://192.168.0.1/admin', 'website'));
    }

    public static function blocked(): array
    {
        return [
            'the domain itself' => ['https://malware-site.com/x'],
            'with www' => ['https:/www.malware-site.com'],
            'a subdomain' => ['https://cdn.phishing-example.net/a.js'],
        ];
    }

    #[DataProvider('blocked')]
    public function test_blocked_domains_and_their_subdomains_are_rejected(string $url): void
    {
        $this->assertCount(1, $this->failuresFor(new SafeUrl, $url, 'website'));
    }

    // This one FAILS against the code from Lesson 4.2
    public function test_a_lookalike_domain_is_not_blocked(): void
    {
        // $this->assertSame([], $this->failuresFor(new SafeUrl, 'https://notmalware-site.com', 'website'));
        $this->assertSame([], $this->failuresFor(new SafeUrl, 'https://notmalware-site.com', 'website'));
    }
}
