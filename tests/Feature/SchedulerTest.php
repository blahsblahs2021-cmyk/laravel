<?php

use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_command_runs_correctly(): void
    {
        // Create old read notifications
        Notification::factory(10)->create([
            'read_at' => now()->subDays(40),
            'created_at' => now()->subDays(40),
        ]);

        // Create recent ones — should NOT be deleted
        Notification::factory(3)->create([
            'read_at' => now()->subDays(5),
            'created_at' => now()->subDays(5),
        ]);

        // Run the command
        $this->artisan('notifications:cleanup --days=30')
            ->expectsOutput('Cleaning up notifications older than 30 days...')
            ->assertExitCode(0);

        // 10 old ones should be gone
        $this->assertEquals(3, Notification::count());
    }

    public function test_sitemap_generates_a_file(): void
    {
        Storage::fake('local');

        Post::factory(5)->published()->create();

        $this->artisan('sitemap:generate')
            ->assertExitCode(0);

        $content = Storage::disk('local')->get('sitemap.xml');
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('<loc>', $content);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml');
    }

    public function test_stats_refresh_recalculates_correctly(): void
    {
        $user = User::factory()->create();

        // User has 3 published posts
        Post::factory(3)->published()->for($user, 'author')->create();

        // Profile might have wrong count
        $user->profile()->update(['post_count' => 0]);

        $this->artisan('stats:refresh')->assertExitCode(0);

        // Should now be 3
        $this->assertEquals(3, $user->profile->fresh()->post_count);
    }

    // Test scheduled task IS registered with the correct frequency
    public function test_cleanup_is_scheduled_daily(): void
    {
        /*$schedule = app(Schedule::class);

        $events = collect($schedule->events())
            ->filter(fn($e) => str_contains($e->command, 'notifications:cleanup'));*/

        $schedule = app(Illuminate\Console\Scheduling\Schedule::class);

        $events = collect($schedule->events())
            ->filter(fn ($event) => str_contains(
                $event->command,
                'notifications:cleanup'
            ));

        $this->assertCount(1, $events);
        $this->assertEquals('0 2 * * *', $events->first()->expression);
    }
}
