<?php

namespace App\Http\Requests\Public;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingSearchRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', Rule::in(config('listings.cities'))],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'verified' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['recommended', 'newest', 'price_asc', 'price_desc'])],
        ];
    }
}
