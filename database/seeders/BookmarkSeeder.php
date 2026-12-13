<?php

// database/seeders/BookmarkSeeder.php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookmarkSeeder extends Seeder
{
    public function run(): void
    {
        $postIds = Post::published()->pluck('id');

        User::pluck('id')->each(function ($userId) use ($postIds) {
            $rows = $postIds->random(min(rand(2, 6), $postIds->count()))
                ->map(fn ($postId) => [
                    'user_id' => $userId,
                    'post_id' => $postId,
                    'created_at' => now()->subDays(rand(0, 30)),
                    'updated_at' => now(),
                ])
                ->all();

            DB::table('bookmarks')->insertOrIgnore($rows);
        });
    }
}
