<?php

use App\Services\CacheService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// ── Daily maintenance — 2am ────────────────────────────────────
// Clean up read notifications older than 30 days — runs daily at 2am
Schedule::command('notifications:cleanup --days=30')
    ->dailyAt('02:00')
    ->withoutOverlapping()   // don't run if previous run still going
    ->runInBackground()      // don't block other scheduled tasks
    ->appendOutputTo(storage_path('logs/scheduler.log'))
    ->environments(['production', 'staging']);

// Refresh post stats — runs every day at 00:30
Schedule::command('stats:refresh')
    ->dailyAt('00:30')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scheduler.log'));

// ---Weekly tasks--------------------------------------
// Prune soft-deleted records — runs every Sunday at 3am
Schedule::command('prune:soft-deletes --days=60')
    ->weekly()
    ->sundays()
    ->at('03:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->environments(['production']);

// Weekly digest — every Monday at 8am
Schedule::command('digest:send')
    ->weekly()
    ->mondays()
    ->at('08:00')
    ->withoutOverlapping()
    ->environments(['production']);

// ── Hourly tasks ───────────────────────────────────────────────
// Regenerate sitemap — runs every hour
Schedule::command('sitemap:generate')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        Log::info('Sitemap generated successfully.');
    })
    ->onFailure(function () {
        Log::error('Sitemap generation failed.');
    });

// ── Cache tasks ────────────────────────────────────────────────
// ── Every 5 minutes ────────────────────────────────────────────

/*// Flush old cache entries — every day at 4am
Schedule::call(function () {
    // Clear any cache keys older than their TTL
    // With file cache, Laravel handles this automatically
    // With Redis, we can be more specific
    \Cache::forget('stats.site');
    \Cache::forget('posts.latest:6');
    \Log::info('Cache partially cleared by scheduler.');
})
->dailyAt('04:00')
->name('cache:partial-flush')
->withoutOverlapping();*/

// Re-cache popular posts — keeps the cache warm
Schedule::call(function () {
    app(CacheService::class)->getFeaturedPosts();
    app(CacheService::class)->getLatestPosts();
})
    ->everyFiveMinutes()
    ->name('warm-post-cache')
    ->withoutOverlapping();
// ->runInBackground();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
