<?php

namespace App\Http\Requests\Landlord;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'rent_amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'bedrooms' => ['required', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['required', 'integer', 'min:0', 'max:20'],
            'is_furnished' => ['boolean'],
            'utilities_included' => ['boolean'],
            'gender_preference' => ['nullable', Rule::in(config('listings.gender_preferences'))],
            'campus_note' => ['nullable', 'string', 'max:255'],
            'city' => ['required', Rule::in(config('listings.cities'))],
            'neighbourhood' => ['required', 'string', 'max:100'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'available_from' => ['nullable', 'date'],
            'amenities' => ['array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
        ];
    }
}
