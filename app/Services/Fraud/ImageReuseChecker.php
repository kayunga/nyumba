<?php

namespace App\Services\Fraud;

use App\Models\Listing;
use App\Models\ListingPhoto;

class ImageReuseChecker
{
    /**
     * SHA-256 checksum of a file.
     */
    public function checksum(string $absolutePath): string
    {
        return hash_file('sha256', $absolutePath) ?: '';
    }

    /**
     * Has this exact image already been used on a different listing?
     */
    public function isReusedOnAnotherListing(string $checksum, ?int $exceptListingId = null): bool
    {
        return ListingPhoto::query()
            ->where('checksum', $checksum)
            ->when($exceptListingId !== null, fn ($q) => $q->where('listing_id', '!=', $exceptListingId))
            ->exists();
    }

    /**
     * Is this image already on THIS listing (or anywhere)?
     */
    public function isReused(string $checksum, ?int $exceptListingId = null): bool
    {
        return ListingPhoto::query()->where('checksum', $checksum)
            ->when($exceptListingId !== null, fn ($q) => $q->where('listing_id', '!=', $exceptListingId))
            ->exists();
    }

    public function countListingsUsing(string $checksum): int
    {
        return ListingPhoto::where('checksum', $checksum)->distinct('listing_id')->count('listing_id');
    }
}
