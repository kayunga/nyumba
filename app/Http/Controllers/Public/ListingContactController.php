<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingContactController extends Controller
{
    /**
     * Reveal the landlord's contact details to a signed-in user.
     */
    public function __invoke(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->status->isLive(), 404);

        $user = $request->user();
        abort_if($user === null, 401);

        abort_if($user->id === $listing->user_id, 403, 'This is your own listing.');

        Enquiry::firstOrCreate(['listing_id' => $listing->id, 'user_id' => $user->id]);

        $phone = $listing->user->phone;
        $text = rawurlencode("Hi, I'm interested in \"{$listing->title}\" on Nyumba: ".route('listings.show', $listing));

        return response()->json([
            'name' => $listing->user->name,
            'phone' => $phone,
            'whatsapp_url' => 'https://wa.me/'.ltrim((string) $phone, '+').'?text='.$text,
            'address_line' => $listing->address_line,
        ]);
    }
}
