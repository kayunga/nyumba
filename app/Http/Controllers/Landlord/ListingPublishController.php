<?php

namespace App\Http\Controllers\Landlord;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Services\Fraud\DuplicateListingDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ListingPublishController extends Controller
{
    public function __construct(private readonly DuplicateListingDetector $duplicates) {}

    /**
     * Publish a draft (or expired/rejected/rented) listing as an unverified, live listing.
     */
    public function store(Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        if ($listing->status->isLive()) {
            return back();
        }

        $user = $listing->user;

        if (! $user->hasVerifiedEmail()) {
            $this->fail('Verify your email address before publishing.');
        }

        if (! $user->hasVerifiedPhone()) {
            $this->fail('Verify your phone number before publishing.');
        }

        if (! $listing->photos()->exists()) {
            $this->fail('Add at least one photo before publishing.');
        }

        $liveCount = $user->listings()->whereIn('status', [ListingStatus::Unverified, ListingStatus::PendingVerification])->count();

        if ($liveCount >= config('listings.max_live_unverified')) {
            $this->fail('You have reached the limit of '.config('listings.max_live_unverified').' live unverified listings. Unpublish one, or get a listing verified.');
        }

        // Fraud: block publishing an obvious duplicate of another landlord's listing.
        if ($this->duplicates->hasDuplicateOnPlatform($listing)) {
            $this->fail('This looks like a duplicate of an existing listing. Contact support if you own the property.');
        }

        $listing->forceFill(['status' => ListingStatus::Unverified, 'published_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your listing is now live (unverified).')]);

        return back();
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        if ($listing->status === ListingStatus::Unverified) {
            $listing->forceFill(['status' => ListingStatus::Draft])->save();
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Listing unpublished.')]);
        }

        return back();
    }

    public function rented(Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        if ($listing->status->isLive()) {
            $listing->forceFill(['status' => ListingStatus::Rented])->save();
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Marked as rented.')]);
        }

        return back();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['publish' => $message]);
    }
}
