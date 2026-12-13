<?php

namespace App\Http\Controllers;

use App\Services\CacheService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private CacheService $cache) {}

    public function index(): View
    {
        $latest = $this->cache->getLatestPosts(6);

        return view('home', compact('latest'));
    }
}
