<?php

namespace Database\Seeders;

use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userIds = User::pluck('id');
        $rows = [];

        Post::published()->pluck('id')->each(function ($postId) use ($userIds, &$rows) {
            $userIds->random(rand(1, min(12, $userIds->count())))
                ->each(function ($userId) use ($postId, &$rows) {
                    $rows[] = [
                        'user_id' => $userId,
                        'likeable_type' => 'post',      // the morph alias, not the class
                        'likeable_id' => $postId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                });
        });

        // insert() skips Eloquent, so it's fast, but it also skips timestamps
        // (hence the manual created_at) and our likes_count sync
        foreach (array_chunk($rows, 500) as $chunk) {
            Like::insert($chunk);
        }

        DB::table('posts')->update([
            'likes_count' => DB::raw(
                "(SELECT COUNT(*) FROM likes
                  WHERE likes.likeable_type = 'post' AND likes.likeable_id = posts.id)"
            ),
        ]);
    }
}
