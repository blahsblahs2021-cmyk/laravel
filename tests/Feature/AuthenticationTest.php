<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // Registration----------------------------
    public function test_a_visitor_can_register(): void
    {
        // Keep the welcome-email job out of this test. It gets its own test in 7.3.
        Bus::fake();

        $this->post('/register', $this->validRegistration())
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);                    // logged in straight away
        $this->assertTrue(Hash::check('Secret123', $user->password));
        $this->assertNotSame('Secret123', $user->password);     // never stored as plain text
        $this->assertNotNull($user->profile);                   // created by User::booted()
    }

    public static function invalidRegistrations(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'password too short' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password'],
            'password has no digit' => [['password', 'OnlyLetters', 'password_confirmation' => 'OnlyLetters'], 'password'],
            'passwords differ' => [['password_confirmation' => 'Different123'], 'password'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_registration_rejects_invalid_input(array $override, string $field): void
    {
        $this->post('/register', array_merge($this->validRegistration(), $override))
            ->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registering_with_a_taken_email_fails(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->post('/register', $this->validRegistration())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    // Login---------------------------------
    public function test_a_user_can_log_in(): void
    {
        $user = User::factory()->create(); // the factory password is "password"
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_sends_you_back_to_where_you_were_going(): void
    {
        $user = User::factory()->create();
        // The auth middleware redirects to login and remembers the URL...
        $this->get('/bookmarks')->assertRedirect(route('login'));
        // .. redirect()->intended() uses it after login
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('bookmarks.index'));
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        // The sixth try is blocked even with CORRECT password
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logged_in_users_are_kept_away_from_the_login_page(): void
    {
        $this->signIn();
        $this->get('/login')->assertRedirect(route('dashboard')); // the guest middleware
    }

    // Logout -----------------------------------
    public function test_a_user_can_logout(): void
    {
        $this->signIn();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    // Deactivate account
    public function test_a_deactivated_user_is_logged_out_on_their_next_request(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();       // EnsureUserIsActive from Lesson 3.2
    }

    // Email verification-----------------------------
    public function test_a_user_can_verify_their_email_with_a_signed_link(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

    }

    public function test_an_unsigned_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->withoutExceptionHandling();
        $this->expectException(InvalidSignatureException::class);

        $this->actingAs($user)->get("/verify-email/{$user->id}/".sha1($user->email));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    /*     public function test_unsigned_verification_link_response(): void
        {
            $user = User::factory()->unverified()->create();

            $response = $this->actingAs($user)
                ->get("/verify-email/{$user->id}/" . sha1($user->email));

            dd([
                'status' => $response->status(),
                'content' => $response->getContent(),
                'exception' => $response->exception,
            ]);

            $response->assertForbidden();
        } */

    // Editing----------------------------------
    public function test_a_user_can_reset_their_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        // Grab the token out of the notification that "would have been sent" and use use ti
        Notification::assertSentto($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NewSecret123',
                'password_confirmation' => 'NewSecret123',
            ])->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('NewSecret123', $user->fresh()->password));
    }
    // Helpers---------------------------

    private function validRegistration(): array
    {
        return [
            'name' => 'Jane Tester',
            'email' => 'jane@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ];
    }
}
