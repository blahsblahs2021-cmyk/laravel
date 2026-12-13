<?php

namespace Tests\Feature;

use App\Jobs\SendWeeklyDigestEmail;
use App\Models\Category;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsoleCommandsTest extends TestCase
{
    use RefreshDatabase;

    // notifications:cleanup--------------------
    public function test_cleanup_deletes_only_old_read_notifications(): void
    {
        $user = User::factory()->create();

        $oldRead = AppNotification::factory()->read()->create([
            'user_id' => $user->id,
            'created_at' => now()->subDays(40),
        ]);
        $oldUnread = AppNotification::factory()->unread()->create([
            'user_id' => $user->id,
            'created_at' => now()->subDays(40),
        ]);
        $recentRed = AppNotification::factory()->read()->create([
            'user_id' => $user->id,
            'created_at' => now()->subDays(5),
        ]);

        $this->artisan('notifications:cleanup', ['--days' => 30])
            ->expectsOutputToContain('Deleted 1 old notifications')
            ->assertSuccessful();

        $this->assertModelMissing($oldRead);
        $this->assertModelExists($oldUnread);
        $this->assertModelExists($recentRed);
    }

    // prune:soft-deletes-----------
    public function test_prune_force_deletes_old_trash_and_cleans_up_after_it(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/old.webp', 'x');

        $old = Post::factory()->published()->create(['cover_image' => 'covers/old.webp']);
        $old->toggleLike(User::factory()->create());
        $old->delete();
        Post::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(90)]);

        $recent = Post::factory()->published()->create();
        $recent->delete();                      // trashed just now

        $this->artisan('prune:soft-deletes', ['--days' => 30])->assertSuccessful();

        $this->assertDatabaseMissing('posts', ['id' => $old->id]); // really gone
        $this->assertDatabaseHas('posts', ['id' => $recent->id]);  // still in the trash
        $this->assertDatabaseCount('likes', 0);                     // the Likable hook from 6.2
        Storage::disk('public')->assertMissing('covers/old.webp'); // the forceDeleted hook from 7.3
    }

    // --sitemap:generate-------------
    public function test_the_sitemap_lists_published_posts_and_is_valid_xml(): void
    {
        // Point public_path() at a temp folder so we never overwrite the real sitemap.xml
        $dir = sys_get_temp_dir().'/sitemap-test'.uniqid();
        mkdir($dir);
        $this->app->usePublicPath($dir);

        $published = Post::factory()->published()->create();
        $draft = Post::factory()->draft()->create();
        Category::factory()->create();

        $this->artisan('sitemap:generate')->assertSuccessful();

        $xml = file_get_contents($dir.'/sitemap.xml');

        libxml_use_internal_errors(true);
        $this->assertNotFalse(simplexml_load_string($xml), 'sitemap.xml is not valid XML');
        $this->assertStringContainsString(route('posts.show', $published->slug), $xml);
        $this->assertStringNotContainsString($draft->slug, $xml);

        @unlink($dir.'/sitemap.xml');
        @rmdir($dir);

    }

    // stats:refresh
    public function test_stats_refresh_recounts_from_scratch(): void
    {
        $author = User::factory()->create();
        $fan = User::factory()->create();

        Post::factory(3)->published()->for($author, 'author')->create();
        Post::factory()->draft()->for($author, 'author')->create(); // not counted
        Post::factory()->published()->for($author, 'author')->create()->delete(); // soft-deleted not counted
        $fan->toggleFollow($author->id);

        Profile::query()->update(['post_count' => 99, 'follower_count' => 99, 'following_count' => 99]);

        $this->artisan('stats:refresh')->assertSuccessful();

        $profile = $author->profile()->first();
        $this->assertSame(3, $profile->post_count);
        $this->assertSame(1, $profile->follower_count);
        $this->assertSame(0, $profile->following_count);
        $this->assertSame(1, $fan->profile()->first()->following_count);
    }

    // --digest:send--------------------------
    public function test_the_digest_is_queued_for_active_opted_in_users_only(): void
    {
        Bus::fake();

        User::factory(2)->create();     // opted in by default
        User::factory()->create()->profile->update(['email_notifications' => false]);
        User::factory()->create(['is_active' => false]);

        $this->artisan('digest:send')
            ->expectsOutputToContain('Queued 2 digest emails')
            ->assertSuccessful();

        Bus::assertDispatchedTimes(SendWeeklyDigestEmail::class, 2);
    }

    // --the schedule itself --------------------
    // A command nobody scheduled never runs, and nothing else will tell you.
    public function test_every_maintenance_command_is_scheduled(): void
    {
        $run = $this->artisan('schedule:list');
        foreach (['notifications:cleanup', 'stats:refresh', 'prune:soft-deletes', 'digest:send', 'sitemap:generate'] as $command) {
            $run->expectsOutputToContain($command);
        }
        $run->assertSuccessful();
    }
}
