<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ImageService
{
    // Process and store an avatar - resize to square
    public function storeAvatar(UploadedFile $file, ?string $old = null): string
    {
        // Delete old avatar
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        // Generate a unique filename
        $filename = 'avatars/'.uniqid('avatar_').'.webp';

        // Read → resize → encode → save
        $image = Image::read($file)
            ->cover(200, 200)       // crop to 200×200 square
            ->toWebp(quality: 85);  // convert to WebP, 85% quality

        Storage::disk('public')->put($filename, $image);

        return $filename;
    }

    // Process and store a cover image
    public function storeCover(UploadedFile $file, ?string $old = null): string
    {
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        $filename = 'covers/'.uniqid('cover_').'.webp';

        $image = Image::read($file)
            ->scaleDown(width: 1200)    // max width 1200px, keep ratio
            ->toWebp(quality: 80);      // WebP at 80% quality

        Storage::disk('public')->put($filename, $image);

        return $filename;
    }

    // Generate a thumbnail from an existing stored image
    public function makeThumbnail(string $path, int $width = 400): string
    {
        $thumb = str_replace('covers/', 'covers/thumbs/', $path);

        $image = Image::read(
            Storage::disk('public')->get($path)
        )
            ->scaleDown(width: $width)
            ->toWebp(quality: 70);

        Storage::disk('public')->put($thumb, $image);

        return $thumb;
    }

    // Delete a file safety - no error if it doesn't exist
    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
