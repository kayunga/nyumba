<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['listing_id' => Listing::factory(), 'user_id' => User::factory()];
    }
}
