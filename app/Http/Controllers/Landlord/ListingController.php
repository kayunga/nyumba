<?php

namespace App\Http\Controllers\Landlord;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Landlord\ListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Amenity;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Listing::class);

        $listings = $request->user()->listings()
            ->with(['photos' => fn ($query) => $query->limit(1)])
            ->withCount('photos')
            ->latest()
            ->get();

        return Inertia::render('landlord/listings/index', [
            'listings' => ListingResource::collection($listings)->resolve(),
            'maxLiveUnverified' => config('listings.max_live_unverified'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Listing::class);

        return Inertia::render('landlord/listings/create', $this->formOptions());
    }

    public function store(ListingRequest $request): RedirectResponse
    {
        Gate::authorize('create', Listing::class);

        $listing = new Listing($request->safe()->except('amenities'));
        $listing->user_id = $request->user()->id;
        $listing->status = ListingStatus::Draft;
        $listing->save();
        $listing->amenities()->sync($request->validated('amenities', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved. Add photos, then publish.')]);

        return to_route('landlord.listings.edit', $listing);
    }

    public function edit(Listing $listing): Response
    {
        Gate::authorize('update', $listing);

        $listing->load(['photos', 'amenities']);

        return Inertia::render('landlord/listings/edit', [
            'listing' => ListingResource::make($listing)->resolve(),
            'maxPhotos' => config('listings.max_photos'),
            ...$this->formOptions(),
        ]);
    }

    public function update(ListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $listing->update($request->safe()->except('amenities'));
        $listing->amenities()->sync($request->validated('amenities', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Listing updated.')]);

        return to_route('landlord.listings.edit', $listing);
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        $listing->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Listing deleted.')]);

        return to_route('landlord.listings.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'amenities' => Amenity::orderBy('name')->get(['id', 'name']),
            'propertyTypes' => collect(PropertyType::cases())
                ->map(fn (PropertyType $type) => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
            'cities' => config('listings.cities'),
        ];
    }
}
