<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicListingResource;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavouriteController extends Controller
{
    public function index(Request $request): Response
    {
        $listings = $request->user()->favouriteListings()
            ->live()
            ->with(['photos' => fn ($query) => $query->limit(1)])
            ->latest('favourites.created_at')
            ->get();

        return Inertia::render('favourites', [
            'listings' => PublicListingResource::collection($listings)->resolve(),
            'favouriteIds' => $listings->pluck('id')->all(),
        ]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status->isLive(), 404);

        $request->user()->favouriteListings()->syncWithoutDetaching([$listing->id]);

        return back();
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $request->user()->favouriteListings()->detach($listing->id);

        return back();
    }
}
