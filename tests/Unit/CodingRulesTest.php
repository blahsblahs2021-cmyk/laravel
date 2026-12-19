<?php

// tests/Unit/CodingRulesTest.php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CodingRulesTest extends TestCase
{
    public function test_env_is_only_called_inside_config_files(): void
    {
        $offenders = collect(File::allFiles(app_path()))
            ->merge(File::allFiles(base_path('routes')))
            ->merge(File::allFiles(resource_path('views')))
            // Matches env('X') but not @env(...), ->env(...), ::env(...) or $env(...)
            ->filter(fn ($file) => preg_match('/(?<![@\w>:$])env\(/', $file->getContents()))
            ->map(fn ($file) => $file->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $offenders, 'Use config() outside config files: env() returns null once config is cached.');
    }
}
