<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_contain_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $response->assertHeader(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->assertHeader(
            'X-Frame-Options',
            'SAMEORIGIN'
        );

        $response->assertHeader(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );
    }

    public function test_registration_is_throttled(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/register', [])->assertSessionHasErrors();   // failed attempts count too
        }

        $this->post('/register', [])->assertStatus(429);
    }
}
