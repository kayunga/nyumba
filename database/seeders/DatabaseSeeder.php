<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AmenitySeeder::class);

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        User::factory()->withVerifiedPhone()->create([
            'name' => 'Test Listing Owner',
            'email' => 'user@example.com',
        ]);

        User::factory()->create(['name' => 'Test Admin', 'email' => 'admin@example.com'])
            ->forceFill(['role' => Role::Admin])->save();

        User::factory()->create(['name' => 'Test Verifier', 'email' => 'verifier@example.com'])
            ->forceFill(['is_verifier' => true])->save();

        $this->call(ListingSeeder::class);
    }
}
