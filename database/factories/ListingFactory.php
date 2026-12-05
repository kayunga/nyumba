<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(PropertyType::cases());
        $neighbourhood = fake()->randomElement(['Kabulonga', 'Woodlands', 'Northmead', 'Kalingalinga', 'Chelstone', 'Northrise', 'Kansenshi']);

        return [
            'user_id' => User::factory(),
            'title' => ucfirst($type->label()).' to rent in '.$neighbourhood,
            'description' => fake()->paragraph(3),
            'property_type' => $type,
            'status' => ListingStatus::Draft,
            'rent_amount' => fake()->numberBetween(8, 150) * 100,
            'deposit_amount' => fake()->numberBetween(8, 150) * 100,
            'bedrooms' => fake()->numberBetween(1, 4),
            'bathrooms' => fake()->numberBetween(1, 3),
            'is_furnished' => fake()->boolean(30),
            'utilities_included' => fake()->boolean(20),
            'city' => fake()->randomElement(config('listings.cities')),
            'neighbourhood' => $neighbourhood,
            'available_from' => now()->addDays(fake()->numberBetween(0, 30)),
        ];
    }

    public function unverified(): static
    {
        return $this->state(['status' => ListingStatus::Unverified, 'published_at' => now()]);
    }
}
