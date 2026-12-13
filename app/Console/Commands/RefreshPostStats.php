<?php

// app/Console/Commands/RefreshPostStats.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshPostStats extends Command
{
    protected $signature = 'stats:refresh';

    protected $description = 'Recalculate denormalized post counts on profiles';

    public function handle(): int
    {
        $this->info('Refreshing post stats...');

        // Recalculate post_count on profiles
        // More reliable than relying on increments/decrements
        DB::table('profiles')
            ->join('users', 'profiles.user_id', '=', 'users.id')
            ->update([
                'profiles.post_count' => DB::raw(
                    '(SELECT COUNT(*)
                    FROM posts
                    WHERE posts.user_id = profiles.user_id
                    AND posts.status = "published"
                    AND posts.deleted_at IS NULL)'
                ),
                'profiles.follower_count' => DB::raw(
                    '(SELECT COUNT(*) FROM follows WHERE follows.following_id = profiles.user_id)'
                ),
                'profiles.following_count' => DB::raw(
                    '(SELECT COUNT(*) FROM follows WHERE follows.follower_id = profiles.user_id)'
                ),
            ]);

        $this->info('Post stats refreshed.');

        return Command::SUCCESS;
    }
}
