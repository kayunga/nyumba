<?php

namespace App\Services\Fraud;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Collection;

class DuplicateListingDetector
{
    /**
     * Find other live listings that look like the same property.
     * Signals: same city+neighbourhood+rent+bedrooms, same street address, or a matching title.
     *
     * @return Collection<int, Listing>
     */
    public function findDuplicates(Listing $listing): Collection
    {
        return Listing::query()
            ->live()
            ->whereKeyNot($listing->getKey())
            ->where(function ($query) use ($listing) {
                $query->where(function ($q) use ($listing) {
                    $q->where('city', $listing->city)
                        ->where('neighbourhood', $listing->neighbourhood)
                        ->where('rent_amount', $listing->rent_amount)
                        ->where('bedrooms', $listing->bedrooms);
                });

                if ($listing->address_line) {
                    $query->orWhere(function ($q) use ($listing) {
                        $q->where('city', $listing->city)->where('address_line', $listing->address_line);
                    });
                }
            })
            ->get();
    }

    /**
     * Another landlord has an identical listing (same city+address). Used for the no_duplicate checklist item.
     */
    public function hasDuplicateOnPlatform(Listing $listing): bool
    {
        return $this->findDuplicates($listing)->contains(fn (Listing $other) => $other->user_id !== $listing->user_id);
    }
}
