<?php

namespace Tests\Feature;

use App\Services\CacheService;
use Mockery\MockInterface;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    public function test_the_home_page_asks_the_cache_service_for_six_posts(): void
    {
        $this->mock(CacheService::class, function (MockInterface $mock) {
            $mock->shouldReceive('getLatestPosts')
                ->once()        // fail the test unless it is called exactly once
                ->with(6)       // ..with exactly this argument
                ->andReturn(collect()); // and answer with an empty collection
        });
        $this->get('/')->assertOk();
    }
}
