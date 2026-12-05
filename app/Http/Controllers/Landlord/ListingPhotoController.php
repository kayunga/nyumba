<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\Landlord\StoreListingPhotoRequest;
use App\Jobs\ProcessListingPhoto;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Services\Fraud\ImageReuseChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ListingPhotoController extends Controller
{
    public function __construct(private readonly ImageReuseChecker $imageChecker) {}

    public function store(StoreListingPhotoRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $position = (int) $listing->photos()->max('position');

        foreach ($request->file('photos') as $file) {
            $checksum = $this->imageChecker->checksum($file->getRealPath());

            if ($this->imageChecker->isReusedOnAnotherListing($checksum, $listing->id)) {
                return back()->withErrors(['photos' => 'One of these photos is already used on another listing. Photo reuse is not allowed.']);
            }

            $path = $file->storeAs(
                "listings/{$listing->id}",
                Str::uuid().'.'.$file->extension(),
                ['disk' => ListingPhoto::disk(), 'visibility' => 'public'],
            );

            $photo = $listing->photos()->create([
                'path' => $path,
                'checksum' => $checksum,
                'position' => ++$position,
            ]);

            ProcessListingPhoto::dispatch($photo);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photos uploaded.')]);

        return back();
    }

    public function destroy(Listing $listing, ListingPhoto $photo): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $photo->delete();

        return back();
    }
}
