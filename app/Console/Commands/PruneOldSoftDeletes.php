<?php

// app/Console/Commands/PruneOldSoftDeletes.php

namespace App\Console\Commands;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Console\Command;

class PruneOldSoftDeletes extends Command
{
    protected $signature = 'prune:soft-deletes {--days=30}';

    protected $description = 'Permanently delete soft-deleted records older than N days';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        // Force delete soft-deleted posts older than N days
        $posts = Post::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->count();

        /*Post::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->forceDelete();*/

        Post::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->each(fn (Post $post) => $post->forceDelete());   // fires events per model

        // Force delete soft-deleted comments
        $comments = Comment::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->count();

        /*Comment::onlyTrashed()
               ->where('deleted_at', '<', $cutoff)
               ->forceDelete();*/

        Comment::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->each(fn (Comment $comment) => $comment->forceDelete());

        $this->info("Pruned {$posts} posts and {$comments} comments.");

        return Command::SUCCESS;
    }
}
