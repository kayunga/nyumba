<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportListingRequest;
use App\Models\Listing;
use App\Models\Report;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * Accept reports from email-verified users for live listings.
     */
    public function store(ReportListingRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status->isLive(), 404);

        Report::create([
            'listing_id' => $listing->id,
            'reporter_id' => $request->user()?->id,
            'reason' => $request->validated('reason'),
            'details' => $request->validated('details'),
            'contact_email' => $request->validated('contact_email') ?? $request->user()?->email,
        ]);

        AuditLogger::log('listing.reported', $listing, ['reason' => $request->validated('reason')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks, our team will review this listing.')]);

        return back();
    }
}
