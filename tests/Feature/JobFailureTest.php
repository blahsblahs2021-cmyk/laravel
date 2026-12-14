<?php

namespace Tests\Feature;

use App\Jobs\SendWelcomeEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class JobFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_welcome_email_is_logged_with_the_user_id(): void
    {
        $logger = Log::spy();
        $user = User::factory()->create();

        (new SendWelcomeEmail($user))->failed(new \RuntimeException('SMTP is down'));

        $logger->shouldHaveReceived('error')
            ->once()
            ->withArgs(fn (string $message, array $context) => $context['user_id'] === $user->id);
    }
}
