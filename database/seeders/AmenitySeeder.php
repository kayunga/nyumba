<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Borehole water', 'ZESCO prepaid meter', 'Wi-Fi / fibre', 'Parking', 'Security guard',
            'Electric fence', 'Walled and gated', 'Solar / backup power', 'Air conditioning',
            'Garden', 'Servants\' quarters', 'Tiled floors', 'Built-in wardrobes', 'Near public transport',
            'Study area', 'Shared kitchen',
        ];

        foreach ($names as $name) {
            Amenity::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
