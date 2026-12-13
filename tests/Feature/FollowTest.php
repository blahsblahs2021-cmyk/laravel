<?php

namespace Tests\Features;

use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow(): void
    {

        Notification::fake();

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        // Follow
        $this->actingAs($alice)->post("/users/{$bob->profile->username}/follow");

        $this->assertTrue($alice->isFollowing($bob->id));
        $this->assertEquals(1, $bob->profile->fresh()->follower_count);
        $this->assertEquals(1, $alice->profile->fresh()->following_count);

        // Same endpoint again = unfollow
        $this->actingAs($alice)->post("/users/{$bob->profile->username}/follow");

        $this->assertFalse($alice->isFollowing($bob->id));
        $this->assertEquals(0, $bob->profile->fresh()->follower_count);
    }

    public function test_cannot_follow_yourself(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/users/{$user->profile->username}/follow")
            ->assertSessionHas('error');

        $this->assertEquals(0, $user->following()->count());
    }

    public function test_follow_notifies_but_unfollow_does_not(): void
    {
        Notification::fake();

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->post("/users/{$bob->profile->username}/follow");
        Notification::assertSentToTimes($bob, NewFollowerNotification::class, 1);

        $this->actingAs($alice)->post("/users/{$bob->profile->username}/follow"); // unfollow
        Notification::assertSentToTimes($bob, NewFollowerNotification::class, 1); // still 1
    }

    public function test_guest_cannot_follow(): void
    {
        $bob = User::factory()->create();

        $this->post("/users/{$bob->profile->username}/follow")
            ->assertRedirect(route('login'));
    }
}
