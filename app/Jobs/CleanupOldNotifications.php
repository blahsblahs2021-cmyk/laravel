<?php

// app/Jobs/CleanupOldNotifications.php

namespace App\Jobs;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupOldNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // public string $queue = 'maintenance';
    public int $tries = 1; // no retry for cleanup jobs

    public function __construct(
        private int $daysOld = 30
    ) {
        $this->onQueue('maintenance');
    }

    public function handle(): void
    {
        // Delete read notifications older than $daysOld days
        $deleted = Notification::whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays($this->daysOld))
            ->delete();

        \Log::info("Cleaned up {$deleted} old notifications.");
    }
}
