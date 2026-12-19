<?php

// app/Console/Commands/Preflight.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class Preflight extends Command
{
    protected $signature   = 'app:preflight';
    protected $description = 'Verify this environment is configured safely for production';

    public function handle(): int
    {
        $url = (string) config('app.url');

        $checks = [
            'APP_ENV is production'               => config('app.env') === 'production',
            'APP_DEBUG is off'                    => config('app.debug') === false,
            'APP_KEY is set'                      => filled(config('app.key')),
            'APP_URL is https and not localhost'  => Str::startsWith($url, 'https://')
                                                     && ! Str::contains($url, ['localhost', '127.0.0.1']),
            'Queue is not sync'                   => config('queue.default') !== 'sync',
            'Cache is not the array driver'       => config('cache.default') !== 'array',
            'Mail is really delivered'            => ! in_array(config('mail.default'), ['log', 'array'], true),
            'Session cookie is HTTPS-only'        => config('session.secure') === true,
            'public/storage link exists'          => is_link(public_path('storage')),
        ];

        foreach ($checks as $label => $passed) {
            $this->line(($passed ? '<fg=green>PASS</>' : '<fg=red>FAIL</>') . "  {$label}");
        }

        $failed = collect($checks)->filter(fn (bool $ok) => ! $ok)->count();

        $failed === 0
            ? $this->info('Ready for production.')
            : $this->error("{$failed} check(s) failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}