<?php

// app/Console/Commands/CleanupOldNotifications.php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Command;

class CleanupOldNotifications extends Command
{
    // The command signature — how you call it
    // {--days=30} = optional option with default of 30
    protected $signature = 'notifications:cleanup {--days=30}';

    // Description shown in php artisan list
    protected $description = 'Delete read notifications older than N days';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        $this->info("Cleaning up notifications older than {$days} days...");

        $deleted = Notification::whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        // $this->info() — green text
        // $this->warn() — yellow text
        // $this->error() — red text
        // $this->line() — plain text
        $this->info("Deleted {$deleted} old notifications.");

        // Return codes: Command::SUCCESS (0), Command::FAILURE (1)
        return Command::SUCCESS;
    }
}
