<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $slug
 * @property string $description
 * @property PropertyType $property_type
 * @property ListingStatus $status
 * @property int $rent_amount
 * @property int|null $deposit_amount
 * @property string $currency
 * @property int $bedrooms
 * @property int $bathrooms
 * @property bool $is_furnished
 * @property bool $utilities_included
 * @property string|null $gender_preference
 * @property string|null $campus_note
 * @property string $city
 * @property string $neighbourhood
 * @property string|null $address_line
 * @property string|null $latitude
 * @property string|null $longitude
 * @property Carbon|null $available_from
 * @property Carbon|null $published_at
 * @property Carbon|null $verified_until
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int $views_count
 */
#[Fillable([
    'title', 'description', 'property_type', 'rent_amount', 'deposit_amount', 'bedrooms', 'bathrooms',
    'is_furnished', 'utilities_included', 'gender_preference', 'campus_note', 'city', 'neighbourhood',
    'address_line', 'latitude', 'longitude', 'available_from',
])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Listing $listing): void {
            $listing->slug ??= Str::slug($listing->title).'-'.Str::lower(Str::random(6));
        });

        static::deleting(function (Listing $listing): void {
            $listing->photos()->get()->each->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'property_type' => PropertyType::class,
            'status' => ListingStatus::class,
            'is_furnished' => 'boolean',
            'utilities_included' => 'boolean',
            'available_from' => 'date',
            'published_at' => 'datetime',
            'verified_until' => 'datetime',
        ];
    }

    /**
     * Listings tenants can currently see.
     *
     * @param  Builder<Listing>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereIn('status', [
            ListingStatus::Unverified,
            ListingStatus::PendingVerification,
            ListingStatus::Verified,
        ]);
    }

    /**
     * Apply the public search filters.
     *
     * @param  Builder<Listing>  $query
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where('title', 'like', $like)->orWhere('neighbourhood', 'like', $like)->orWhere('campus_note', 'like', $like);
            }))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $min) => $q->where('rent_amount', '>=', $min))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $max) => $q->where('rent_amount', '<=', $max))
            ->when(isset($filters['bedrooms']), fn (Builder $q) => $q->where('bedrooms', '>=', $filters['bedrooms']))
            ->when($filters['property_type'] ?? null, fn (Builder $q, string $type) => $q->where('property_type', $type))
            ->when($filters['verified'] ?? false, fn (Builder $q) => $q->where('status', ListingStatus::Verified));

        match ($filters['sort'] ?? 'recommended') {
            'price_asc' => $query->orderBy('rent_amount'),
            'price_desc' => $query->orderByDesc('rent_amount'),
            'newest' => $query->latest('published_at'),
            default => $query->orderByRaw("status = 'verified' desc")->latest('published_at'),
        };
    }

    public function isVerified(): bool
    {
        return $this->status === ListingStatus::Verified
            && ($this->verified_until === null || $this->verified_until->isFuture());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ListingPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('position');
    }

    /**
     * @return HasMany<VerificationRequest, $this>
     */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    /**
     * @return BelongsToMany<Amenity, $this>
     */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class);
    }
}
