<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Listing;
use App\Models\VerificationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationRequest>
 */
class VerificationRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'user_id' => fn (array $attributes) => Listing::query()->whereKey($attributes['listing_id'])->valueOrFail('user_id'),
            'status' => VerificationStatus::Paid,
            'checklist' => [],
            'documents' => [],
        ];
    }
}
