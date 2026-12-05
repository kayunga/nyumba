<?php

namespace App\Http\Controllers\Landlord;

use App\Enums\ListingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $listings = Listing::query()->where('user_id', $user->id)->withCount('photos')->latest()->get();

        $listingIds = $listings->pluck('id');

        $enquiriesQuery = Enquiry::query()->whereIn('listing_id', $listingIds);

        return Inertia::render('landlord/dashboard', [
            'stats' => [
                'listings_total' => $listings->count(),
                'listings_live' => $listings->filter(fn (Listing $l) => $l->status->isLive())->count(),
                'listings_verified' => $listings->filter(fn (Listing $l) => $l->isVerified())->count(),
                'views_total' => $listings->sum('views_count'),
                'enquiries_total' => (clone $enquiriesQuery)->count(),
                'favourites_total' => (int) \DB::table('favourites')->whereIn('listing_id', $listingIds)->count(),
                'verification_pending' => $listings->filter(fn (Listing $l) => $l->status === ListingStatus::PendingVerification)->count(),
                'revenue_kwacha' => (int) Payment::where('user_id', $user->id)->where('status', PaymentStatus::Paid)->sum('amount'),
                'revenue_refunded_kwacha' => (int) Payment::where('user_id', $user->id)->where('status', PaymentStatus::Refunded)->sum('amount'),
            ],
            'recentEnquiries' => (clone $enquiriesQuery)->with('listing:id,title,slug')->latest()->limit(5)->get()
                ->map(fn (Enquiry $e) => ['id' => $e->id, 'listing_title' => $e->listing?->title, 'listing_slug' => $e->listing?->slug, 'at' => $e->created_at->toIso8601String()])->all(),
            'listings' => $listings->take(5)->map(fn (Listing $l) => [
                'id' => $l->id, 'title' => $l->title, 'slug' => $l->slug, 'status' => $l->status->value, 'views_count' => $l->views_count,
            ])->all(),
        ]);
    }
}
