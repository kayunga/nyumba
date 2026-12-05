<?php

use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('duplicate listing across landlords cannot be published', function () {
    $a = User::factory()->withVerifiedPhone()->create();
    $b = User::factory()->withVerifiedPhone()->create();

    // Landlord A has a live listing for the same property.
    Listing::factory()->unverified()->for($a)->create(['city' => 'Lusaka', 'neighbourhood' => 'Kabulonga', 'rent_amount' => 3000, 'bedrooms' => 2]);

    // Landlord B tries to publish an identical listing.
    $dup = Listing::factory()->for($b)->create(['city' => 'Lusaka', 'neighbourhood' => 'Kabulonga', 'rent_amount' => 3000, 'bedrooms' => 2]);
    ListingPhoto::factory()->for($dup)->create();

    $this->actingAs($b)->post(route('landlord.listings.publish', $dup))->assertSessionHasErrors('publish');
    expect($dup->fresh()->status->value)->toBe('draft');
});

test('the same image cannot be reused on another listing', function () {
    Storage::fake('public');
    Queue::fake();
    $a = User::factory()->create();
    $b = User::factory()->create();

    $file = UploadedFile::fake()->image('shared.jpg');
    // reuse the exact same bytes twice
    $bytes = file_get_contents($file->getRealPath());
    $tmpA = tempnam(sys_get_temp_dir(), 'a').'.jpg';
    $tmpB = tempnam(sys_get_temp_dir(), 'b').'.jpg';
    file_put_contents($tmpA, $bytes);
    file_put_contents($tmpB, $bytes);

    $listingA = Listing::factory()->for($a)->create();
    $listingB = Listing::factory()->for($b)->create();

    $this->actingAs($a)->post(route('landlord.listings.photos.store', $listingA), ['photos' => [new UploadedFile($tmpA, 'shared.jpg', 'image/jpeg', null, true)]])->assertSessionHasNoErrors();
    $this->actingAs($b)->post(route('landlord.listings.photos.store', $listingB), ['photos' => [new UploadedFile($tmpB, 'shared.jpg', 'image/jpeg', null, true)]])->assertSessionHasErrors('photos');

    expect($listingB->photos()->count())->toBe(0);
});
