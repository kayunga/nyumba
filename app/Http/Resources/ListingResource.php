<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'property_type' => $this->property_type->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rent_amount' => $this->rent_amount,
            'deposit_amount' => $this->deposit_amount,
            'currency' => $this->currency,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'is_furnished' => $this->is_furnished,
            'utilities_included' => $this->utilities_included,
            'gender_preference' => $this->gender_preference,
            'campus_note' => $this->campus_note,
            'city' => $this->city,
            'neighbourhood' => $this->neighbourhood,
            'address_line' => $this->address_line,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'available_from' => $this->available_from?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
            'views_count' => $this->views_count,
            'photos_count' => $this->whenCounted('photos'),
            'cover_url' => $this->whenLoaded('photos', fn () => $this->photos->first()?->thumbnailUrl()),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'url' => $photo->url(),
                'thumbnail_url' => $photo->thumbnailUrl(),
            ])->all()),
            'amenity_ids' => $this->whenLoaded('amenities', fn () => $this->amenities->pluck('id')->all()),
        ];
    }
}
