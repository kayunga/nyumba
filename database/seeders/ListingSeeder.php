<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use App\Models\Amenity;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

class ListingSeeder extends Seeder
{
    public function run(): void
    {
        $landlord = User::where('email', 'user@example.com')->firstOrFail();

        $demos = [
            ['title' => 'Furnished room near UNZA', 'property_type' => PropertyType::Room, 'city' => 'Lusaka', 'neighbourhood' => 'Kalingalinga', 'rent_amount' => 950, 'bedrooms' => 1, 'bathrooms' => 1, 'is_furnished' => true, 'campus_note' => '8 min walk to UNZA', 'status' => ListingStatus::Verified, 'verified_until' => now()->addDays(60)],
            ['title' => 'Secure 2-bed apartment', 'property_type' => PropertyType::Apartment, 'city' => 'Lusaka', 'neighbourhood' => 'Kabulonga', 'rent_amount' => 4200, 'bedrooms' => 2, 'bathrooms' => 2, 'status' => ListingStatus::Unverified],
            ['title' => 'Student studio, Woodlands', 'property_type' => PropertyType::Studio, 'city' => 'Lusaka', 'neighbourhood' => 'Woodlands', 'rent_amount' => 1500, 'bedrooms' => 1, 'bathrooms' => 1, 'status' => ListingStatus::Unverified],
            ['title' => '3-bed house, Wuseishi', 'property_type' => PropertyType::House, 'city' => 'Ndola', 'neighbourhood' => 'Wuseishi', 'rent_amount' => 3800, 'bedrooms' => 3, 'bathrooms' => 2, 'status' => ListingStatus::Verified, 'verified_until' => now()->addDays(45)],
            ['title' => 'Bedsitter near CBU', 'property_type' => PropertyType::Bedsitter, 'city' => 'Ndola', 'neighbourhood' => 'Kansenshi', 'rent_amount' => 1300, 'bedrooms' => 1, 'bathrooms' => 1, 'is_furnished' => true, 'campus_note' => 'Near CBU', 'status' => ListingStatus::Unverified],
            ['title' => 'Short-let shared house', 'property_type' => PropertyType::SharedHouse, 'city' => 'Ndola', 'neighbourhood' => 'Roan', 'rent_amount' => 750, 'bedrooms' => 1, 'bathrooms' => 1, 'status' => ListingStatus::Unverified, 'gender_preference' => 'any'],
        ];

        $amenitySlugs = ['borehole-water', 'zesco-prepaid-meter', 'security-guard', 'walled-and-gated', 'parking', 'wi-fi-fibre', 'solar-backup-power'];

        foreach ($demos as $index => $data) {
            $listing = Listing::create([
                ...$data,
                'user_id' => $landlord->id,
                'description' => "Demo listing. {$data['title']}. Secure, well-located property in {$data['neighbourhood']}, {$data['city']}. Water, prepaid electricity, and a quiet street. Contact the landlord to arrange a viewing. (Seed data - not a real listing.)",
                'deposit_amount' => $data['rent_amount'],
                'currency' => 'ZMW',
                'available_from' => now()->addDays(7),
                'published_at' => now()->subDays($index),
            ]);

            $listing->amenities()->sync(
                Amenity::whereIn('slug', $amenitySlugs)->inRandomOrder()->limit(4)->pluck('id')->all(),
            );

            $this->seedPhotos($listing, $index);
        }
    }

    private function seedPhotos(Listing $listing, int $index): void
    {
        $samples = collect(glob(database_path('seeders/images/house-*.*')) ?: [])->values();
        $colors = ['#0d9488', '#2563eb', '#7c3aed', '#dc2626', '#ea580c', '#16a34a'];

        for ($i = 1; $i <= 2; $i++) {
            $path = "listings/{$listing->id}/seed-{$i}.webp";

            if ($samples->isNotEmpty()) {
                // Real sample photo -> re-encode WebP + thumbnail (strips EXIF), matching production pipeline.
                $source = $samples[($index * 2 + $i) % $samples->count()];
                $original = (string) file_get_contents($source);

                $full = Image::decodeBinary($original)->scaleDown(width: 1600)->encode(new WebpEncoder(quality: 78));
                $thumb = Image::decodeBinary($original)->scaleDown(width: 480)->encode(new WebpEncoder(quality: 70));

                Storage::disk(ListingPhoto::disk())->put($path, (string) $full, 'public');
                Storage::disk(ListingPhoto::disk())->put(str_replace('.webp', '-thumb.webp', $path), (string) $thumb, 'public');

                ListingPhoto::create([
                    'listing_id' => $listing->id,
                    'path' => $path,
                    'thumbnail_path' => str_replace('.webp', '-thumb.webp', $path),
                    'checksum' => hash('sha256', $original),
                    'position' => $i,
                    'processed_at' => now(),
                ]);

                continue;
            }

            // Fallback: generated placeholder (no sample images present).
            $binary = Image::createImage(1200, 900)->fill($colors[($index + $i) % count($colors)])->encode(new WebpEncoder(quality: 70))->toString();
            Storage::disk(ListingPhoto::disk())->put($path, $binary, 'public');

            ListingPhoto::create([
                'listing_id' => $listing->id,
                'path' => $path,
                'thumbnail_path' => $path,
                'checksum' => hash('sha256', $binary),
                'position' => $i,
                'processed_at' => now(),
            ]);
        }
    }
}
