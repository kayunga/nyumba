<?php

namespace App\Http\Controllers\Public;

use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ListingSearchRequest;
use App\Http\Resources\PublicListingResource;
use App\Models\Listing;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ListingSearchController extends Controller
{
    public function index(ListingSearchRequest $request): Response
    {
        $filters = $request->validated();

        $listings = Listing::query()
            ->live()
            ->filter($filters)
            ->with(['photos' => fn ($query) => $query->limit(1)])
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('listings/index', [
            'listings' => PublicListingResource::collection($listings),
            'filters' => (object) $filters,
            'cities' => config('listings.cities'),
            'propertyTypes' => collect(PropertyType::cases())
                ->map(fn (PropertyType $type) => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
            'favouriteIds' => $this->favouriteIds($request, $listings->pluck('id')),
        ]);
    }

    /**
     * @param  Collection<int, int>  $listingIds
     * @return array<int, int>
     */
    private function favouriteIds(ListingSearchRequest $request, $listingIds): array
    {
        return $request->user()
            ?->favouriteListings()
            ->whereIn('listings.id', $listingIds)
            ->pluck('listings.id')
            ->all() ?? [];
    }
}
