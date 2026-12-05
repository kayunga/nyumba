<?php

namespace App\Http\Requests\Landlord;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class StoreListingPhotoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $listing = $this->route('listing');
        $count = $listing instanceof Listing ? $listing->photos()->count() : 0;
        $remaining = max(0, (int) config('listings.max_photos') - $count);

        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.$remaining],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('listings.photo_max_kilobytes')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photos.max' => 'You can add at most :max more photo(s) to this listing.'];
    }
}
