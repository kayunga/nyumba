<?php

namespace App\Jobs;

use App\Models\ListingPhoto;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Re-encodes an uploaded photo as WebP (strips EXIF, including GPS) and creates a thumbnail.
 */
class ProcessListingPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public ListingPhoto $photo) {}

    public function handle(): void
    {
        ini_set('memory_limit', '512M');
        $disk = Storage::disk(ListingPhoto::disk());
        $directory = dirname($this->photo->path);
        $name = pathinfo($this->photo->path, PATHINFO_FILENAME);

        $original = $disk->get($this->photo->path);

        $full = Image::decodeBinary($original)->scaleDown(width: 1600)->encode(new WebpEncoder(quality: 78));
        $thumb = Image::decodeBinary($original)->scaleDown(width: 480)->encode(new WebpEncoder(quality: 70));

        $fullPath = "{$directory}/{$name}.webp";
        $thumbPath = "{$directory}/{$name}-thumb.webp";

        $disk->put($fullPath, (string) $full, 'public');
        $disk->put($thumbPath, (string) $thumb, 'public');

        if ($fullPath !== $this->photo->path) {
            $disk->delete($this->photo->path);
        }

        $this->photo->update([
            'path' => $fullPath,
            'thumbnail_path' => $thumbPath,
            'processed_at' => now(),
        ]);
    }
}
