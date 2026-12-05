<?php

namespace App\Models;

use Database\Factories\ListingPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $listing_id
 * @property string $path
 * @property string|null $thumbnail_path
 * @property string $checksum
 * @property int $position
 * @property Carbon|null $processed_at
 */
class ListingPhoto extends Model
{
    /** @use HasFactory<ListingPhotoFactory> */
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleting(function (ListingPhoto $photo): void {
            Storage::disk(self::disk())->delete(array_filter([$photo->path, $photo->thumbnail_path]));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public static function disk(): string
    {
        return config('listings.photo_disk');
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        return $this->publicUrl($this->path);
    }

    public function thumbnailUrl(): string
    {
        return $this->publicUrl($this->thumbnail_path ?? $this->path);
    }

    private function publicUrl(string $path): string
    {
        $disk = Storage::disk(self::disk());
        $url = $disk->url($path);

        // Local disks: serve a host-relative URL so the app works regardless of APP_URL host.
        $driver = config('filesystems.disks.'.self::disk().'.driver');

        if ($driver === 'local' && $url !== '') {
            $appUrl = rtrim((string) config('app.url'), '/');

            if ($appUrl !== '' && str_starts_with($url, $appUrl)) {
                $url = substr($url, strlen($appUrl));
            }

            // also strip a bare localhost origin if it slipped in
            $url = (string) preg_replace('#^https?://(127\.0\.0\.1|localhost)(:\d+)?#', '', $url);
        }

        return $url;
    }
}
