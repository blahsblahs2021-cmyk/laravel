<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NoEnvOutsideConfigTest extends TestCase
{
    public function test_env_is_not_used_outside_configuration_files(): void
    {
        $files = File::allFiles(app_path());

        foreach ($files as $file) {
            $contents = File::get($file->getPathname());

            $this->assertDoesNotMatchRegularExpression(
                '/\benv\s*\(/',
                $contents,
                "Direct env() usage found in: {$file->getPathname()}"
            );
        }
    }
}
