<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Jobs\ProcessListingPhoto;
use App\Models\Amenity;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function listingPayload(array $overrides = []): array
{
    return array_merge([
        'title' => '2-bedroom flat near UNZA',
        'description' => 'A bright, secure flat with water and a prepaid meter, ten minutes from campus.',
        'property_type' => 'apartment',
        'rent_amount' => 3500,
        'deposit_amount' => 3500,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'city' => 'Lusaka',
        'neighbourhood' => 'Kalingalinga',
    ], $overrides);
}

test('an unverified user can access their listing management page', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('landlord.listings.index'))->assertOk();
});

test('a user creates a draft listing with amenities', function () {
    $user = User::factory()->unverified()->create();
    $amenity = Amenity::factory()->create();

    $response = $this->actingAs($user)->post(route('landlord.listings.store'), listingPayload([
        'amenities' => [$amenity->id],
    ]));

    $listing = Listing::firstOrFail();
    $response->assertRedirect(route('landlord.listings.edit', $listing));
    expect($listing->status)->toBe(ListingStatus::Draft)
        ->and($listing->user_id)->toBe($user->id)
        ->and($user->fresh()->role)->toBe(Role::User)
        ->and($listing->slug)->toStartWith('2-bedroom-flat-near-unza-')
        ->and($listing->amenities->pluck('id')->all())->toBe([$amenity->id]);
});

test('listing validation rejects bad input', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('landlord.listings.store'), listingPayload(['city' => 'Kitwe', 'rent_amount' => 0, 'description' => 'short']))
        ->assertSessionHasErrors(['city', 'rent_amount', 'description']);
});

test('a landlord cannot edit or delete another landlords listing', function () {
    $listing = Listing::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('landlord.listings.edit', $listing))->assertForbidden();
    $this->actingAs($other)->put(route('landlord.listings.update', $listing), listingPayload())->assertForbidden();
    $this->actingAs($other)->delete(route('landlord.listings.destroy', $listing))->assertForbidden();
});

test('updating a listing can switch off boolean flags and amenities', function () {
    $landlord = User::factory()->create();
    $listing = Listing::factory()->for($landlord)->create(['is_furnished' => true]);
    $listing->amenities()->attach(Amenity::factory()->create());

    $this->actingAs($landlord)->put(route('landlord.listings.update', $listing), listingPayload(['is_furnished' => 0]))
        ->assertRedirect();

    expect($listing->fresh()->is_furnished)->toBeFalse()
        ->and($listing->amenities()->count())->toBe(0);
});

test('photo uploads are stored and queued for processing', function () {
    Storage::fake('public');
    Queue::fake();
    $landlord = User::factory()->create();
    $listing = Listing::factory()->for($landlord)->create();

    $this->actingAs($landlord)->post(route('landlord.listings.photos.store', $listing), [
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ])->assertRedirect();

    expect($listing->photos)->toHaveCount(2);
    Storage::disk('public')->assertExists($listing->photos->first()->path);
    Queue::assertPushed(ProcessListingPhoto::class, 2);
});

test('non-image and excess photo uploads are rejected', function () {
    Storage::fake('public');
    $landlord = User::factory()->create();
    $listing = Listing::factory()->for($landlord)->create();
    ListingPhoto::factory()->count(config('listings.max_photos'))->for($listing)->create();

    $this->actingAs($landlord)->post(route('landlord.listings.photos.store', $listing), [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertSessionHasErrors('photos');

    $empty = Listing::factory()->for($landlord)->create();
    $this->actingAs($landlord)->post(route('landlord.listings.photos.store', $empty), [
        'photos' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
    ])->assertSessionHasErrors('photos.0');
});

test('processing a photo creates webp and thumbnail files', function () {
    Storage::fake('public');
    $listing = Listing::factory()->create();
    $path = UploadedFile::fake()->image('a.jpg', 2000, 1500)->storeAs("listings/{$listing->id}", 'orig.jpg', 'public');
    $photo = ListingPhoto::factory()->for($listing)->create(['path' => $path]);

    ProcessListingPhoto::dispatchSync($photo);

    $photo->refresh();
    expect($photo->path)->toEndWith('.webp')->and($photo->processed_at)->not->toBeNull();
    Storage::disk('public')->assertExists([$photo->path, $photo->thumbnail_path]);
    Storage::disk('public')->assertMissing($path);
});

test('publishing requires a verified phone, a photo and respects the live limit', function () {
    $landlord = User::factory()->create();
    $listing = Listing::factory()->for($landlord)->create();

    $this->actingAs($landlord)->post(route('landlord.listings.publish', $listing))
        ->assertSessionHasErrors('publish');

    $landlord->forceFill(['phone' => '+260977123456', 'phone_verified_at' => now()])->save();
    $this->actingAs($landlord)->post(route('landlord.listings.publish', $listing))
        ->assertSessionHasErrors('publish');

    ListingPhoto::factory()->for($listing)->create();
    Listing::factory()->unverified()->count(config('listings.max_live_unverified'))->for($landlord)->create();
    $this->actingAs($landlord)->post(route('landlord.listings.publish', $listing))
        ->assertSessionHasErrors('publish');

    expect($listing->fresh()->status)->toBe(ListingStatus::Draft);
});

test('a user with an unverified email cannot publish a listing', function () {
    $user = User::factory()->unverified()->withVerifiedPhone()->create();
    $listing = Listing::factory()->for($user)->create();
    ListingPhoto::factory()->for($listing)->create();

    $this->actingAs($user)
        ->post(route('landlord.listings.publish', $listing))
        ->assertSessionHasErrors('publish');

    expect($listing->fresh()->status)->toBe(ListingStatus::Draft);
});

test('a landlord can publish, unpublish and mark a listing as rented', function () {
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = Listing::factory()->for($landlord)->create();
    ListingPhoto::factory()->for($listing)->create();

    $this->actingAs($landlord)->post(route('landlord.listings.publish', $listing))->assertSessionHasNoErrors();
    expect($listing->fresh()->status)->toBe(ListingStatus::Unverified)
        ->and($listing->fresh()->published_at)->not->toBeNull();

    $this->actingAs($landlord)->delete(route('landlord.listings.unpublish', $listing));
    expect($listing->fresh()->status)->toBe(ListingStatus::Draft);

    $this->actingAs($landlord)->post(route('landlord.listings.publish', $listing));
    $this->actingAs($landlord)->post(route('landlord.listings.rented', $listing));
    expect($listing->fresh()->status)->toBe(ListingStatus::Rented);
});

test('deleting a user removes their listings and photo files', function () {
    Storage::fake('public');
    $landlord = User::factory()->create();
    $listing = Listing::factory()->for($landlord)->create();
    $path = UploadedFile::fake()->image('a.jpg')->storeAs('listings/1', 'a.jpg', 'public');
    ListingPhoto::factory()->for($listing)->create(['path' => $path]);

    $landlord->delete();

    expect(Listing::count())->toBe(0)->and(ListingPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing($path);
});
