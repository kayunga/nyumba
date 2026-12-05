<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tenant-facing listing. Never exposes landlord contact details or the street address.
 *
 * @mixin Listing
 */
class PublicListingResource extends JsonResource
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
            'property_type_label' => $this->property_type->label(),
            'is_verified' => $this->isVerified(),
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
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'available_from' => $this->available_from?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
            'cover_url' => $this->whenLoaded('photos', fn () => $this->photos->first()?->thumbnailUrl()),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'url' => $photo->url(),
                'thumbnail_url' => $photo->thumbnailUrl(),
            ])->all()),
            'amenities' => $this->whenLoaded('amenities', fn () => $this->amenities->pluck('name')->all()),
        ];
    }
}
