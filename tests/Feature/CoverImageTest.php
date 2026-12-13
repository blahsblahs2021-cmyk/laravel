<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_soft_deleted_post_keeps_its_cover_so_it_can_be_restored(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/cover.webp', 'fake image');

        $post = Post::factory()->published()->create(['cover_image' => 'covers/cover.webp']);

        $post->delete();                        // soft delete
        Storage::disk('public')->assertExists('covers/cover.webp'); // must survive

        $post->restore();
        Storage::disk('public')->assertExists('covers/cover.webp');

        $post->forceDelete(); // permanent delete
        Storage::disk('public')->assertMissing('covers/cover.webp'); // now it goes
    }
}
