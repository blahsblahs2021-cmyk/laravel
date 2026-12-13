<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    // Runs after the app boots but BEFORE RefreshDatabase wipes anything
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_contains($database, 'test')) {
            throw new \RuntimeException(
                "Refusing to run tests against '$database'. ".
                "Point DB_DATABASE at a database with 'test' in its name, or use :memory:."
            );
        }
    }

    // Used by almost every feature test: create a user and act as them
    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    protected function countQueries(\Closure $callback): int
    {
        Cache::flush(); // every measurement starts cold, so a warm cache can't hide a regression
        DB::flushQueryLog();
        DB::enableQueryLog();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
