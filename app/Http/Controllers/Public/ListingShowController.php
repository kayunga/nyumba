<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicListingResource;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ListingShowController extends Controller
{
    public function __invoke(Request $request, Listing $listing): Response
    {
        $user = $request->user();
        $isOwner = $user !== null && $user->id === $listing->user_id;

        abort_unless($listing->status->isLive() || $isOwner, 404);

        if (! $isOwner) {
            $listing->increment('views_count');
        }

        $listing->load(['photos', 'amenities']);

        $summary = sprintf(
            '%s in %s, %s: K%s/month, %d bed. %s',
            $listing->property_type->label(),
            $listing->neighbourhood,
            $listing->city,
            number_format($listing->rent_amount),
            $listing->bedrooms,
            $listing->isVerified() ? 'Verified by Nyumba.' : 'Unverified listing.',
        );

        return Inertia::render('listings/show', [
            'listing' => PublicListingResource::make($listing)->resolve(),
            'isFavourite' => $user?->favouriteListings()->whereKey($listing->id)->exists() ?? false,
            'canContact' => $listing->status->isLive() && ! $isOwner,
            'seo' => [
                'title' => $listing->title,
                'description' => Str::limit($summary.' '.$listing->description, 200),
                'image' => ($listing->photos->first()?->url() ? url($listing->photos->first()->url()) : null),
                'url' => route('listings.show', $listing),
            ],
        ]);
    }
}
