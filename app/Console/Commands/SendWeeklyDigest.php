<?php

// app/Console/Commands/SendWeeklyDigest.php

namespace App\Console\Commands;

use App\Jobs\SendWeeklyDigestEmail;
use App\Models\User;
use Illuminate\Console\Command;

class SendWeeklyDigest extends Command
{
    protected $signature = 'digest:send';

    protected $description = 'Queue weekly digest emails for all active subscribers';

    public function handle(): int
    {
        $this->info('Queuing weekly digest emails...');

        $count = 0;

        // Only send to users who want email notifications
        User::active()
            ->whereHas('profile', fn ($q) => $q->where('email_notifications', true))
            ->with('profile')
            ->chunk(100, function ($users) use (&$count) {
                foreach ($users as $user) {
                    SendWeeklyDigestEmail::dispatch($user);
                    $count++;
                }
            });

        $this->info("Queued {$count} digest emails.");

        return Command::SUCCESS;
    }
}
