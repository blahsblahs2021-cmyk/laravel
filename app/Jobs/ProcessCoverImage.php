<?php

// app/Jobs/ProcessCoverImage.php

namespace App\Jobs;

use App\Models\Post;
use App\Services\ImageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ProcessCoverImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120; // image processing can be slow

    public function __construct(
        public readonly Post $post,
        public readonly string $rawPath, // path of the unprocessed upload
    ) {
        $this->onQueue('images');
    }

    public function handle(ImageService $imageService): void
    // ↑ Laravel auto-injects from the service container
    {
        $post = Post::find($this->post->id);

        if (! $post) {
            // Post was deleted — clean up the raw file and stop
            Storage::disk('public')->delete($this->rawPath);

            return;
        }

        // Read the raw uploaded file
        $rawContents = Storage::disk('public')->get($this->rawPath);

        if (! $rawContents) {
            return;
        }

        // Process — resize and convert to WebP
        $processedPath = 'covers/'.uniqid('cover_').'.webp';

        $image = Image::read($rawContents)
            ->scaleDown(width: 1200)
            ->toWebp(quality: 80);

        Storage::disk('public')->put($processedPath, $image);

        // Delete the raw original
        Storage::disk('public')->delete($this->rawPath);

        // Update the post with the processed path
        $post->update(['cover_image' => $processedPath]);

        // Also generate a thumbnail
        $thumb = Image::read($image)
            ->scaleDown(width: 400)
            ->toWebp(quality: 70);

        Storage::disk('public')->put(
            'covers/thumbs/'.basename($processedPath),
            $thumb
        );
    }

    public function failed(\Throwable $e): void
    {
        // Clean up the raw file
        Storage::disk('public')->delete($this->rawPath);

        \Log::error('ProcessCoverImage failed', [
            'post_id' => $this->post->id,
            'path' => $this->rawPath,
            'error' => $e->getMessage(),
        ]);
    }
}
