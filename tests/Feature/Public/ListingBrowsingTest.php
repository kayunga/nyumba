<?php

use App\Enums\ListingStatus;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;

function liveListing(array $attributes = []): Listing
{
    return Listing::factory()->unverified()->create($attributes);
}

test('search only shows live listings', function () {
    liveListing(['title' => 'Live one']);
    Listing::factory()->create(['title' => 'Draft one']);
    Listing::factory()->create(['title' => 'Rented one', 'status' => ListingStatus::Rented]);

    $this->get(route('listings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('listings/index')
            ->has('listings.data', 1)
            ->where('listings.data.0.title', 'Live one'));
});

test('search filters by city, price, bedrooms, type and verified only', function () {
    liveListing(['title' => 'A', 'city' => 'Lusaka', 'rent_amount' => 2000, 'bedrooms' => 1, 'property_type' => 'room']);
    liveListing(['title' => 'B', 'city' => 'Ndola', 'rent_amount' => 5000, 'bedrooms' => 3, 'property_type' => 'house']);
    liveListing(['title' => 'C', 'city' => 'Lusaka', 'rent_amount' => 6000, 'bedrooms' => 3, 'property_type' => 'house', 'status' => ListingStatus::Verified]);

    $titles = fn (array $query) => collect($this->get(route('listings.index', $query))->viewData('page')['props']['listings']['data'])->pluck('title')->sort()->values()->all();

    expect($titles(['city' => 'Lusaka']))->toBe(['A', 'C'])
        ->and($titles(['min_price' => 3000, 'max_price' => 5500]))->toBe(['B'])
        ->and($titles(['bedrooms' => 3]))->toBe(['B', 'C'])
        ->and($titles(['property_type' => 'room']))->toBe(['A'])
        ->and($titles(['verified' => 1]))->toBe(['C']);
});

test('verified listings rank first by default', function () {
    liveListing(['title' => 'Unverified newer', 'published_at' => now()]);
    liveListing(['title' => 'Verified older', 'status' => ListingStatus::Verified, 'published_at' => now()->subDays(5)]);

    $first = $this->get(route('listings.index'))->viewData('page')['props']['listings']['data'][0];

    expect($first['title'])->toBe('Verified older')->and($first['is_verified'])->toBeTrue();
});

test('invalid filters are rejected', function () {
    $this->get(route('listings.index', ['city' => 'Atlantis']))->assertSessionHasErrors('city');
});

test('listing page uses the slug, exposes seo data and hides contact details', function () {
    $listing = liveListing();

    $response = $this->get(route('listings.show', $listing))->assertOk();

    expect(route('listings.show', $listing))->toEndWith('/listings/'.$listing->slug);
    $response->assertInertia(fn ($page) => $page->component('listings/show')
        ->where('seo.title', $listing->title)
        ->where('seo.url', route('listings.show', $listing))
        ->missing('listing.address_line')
        ->missing('listing.phone'));
    expect($response->getContent())->not->toContain($listing->user->phone ?? 'no-phone');
});

test('draft listings are hidden from the public but visible to their owner', function () {
    $draft = Listing::factory()->create();

    $this->get(route('listings.show', $draft))->assertNotFound();
    $this->actingAs($draft->user)->get(route('listings.show', $draft))->assertOk();
});

test('views are counted for visitors but not for the owner', function () {
    $listing = liveListing();

    $this->get(route('listings.show', $listing));
    $this->actingAs($listing->user)->get(route('listings.show', $listing));

    expect($listing->fresh()->views_count)->toBe(1);
});

test('contact details require login', function () {
    $listing = liveListing();

    $this->postJson(route('listings.contact', $listing))->assertUnauthorized();

    expect(Enquiry::count())->toBe(0);
});

test('an unverified tenant sees contact details and an enquiry is recorded once', function () {
    $landlord = User::factory()->create(['phone' => '+260977123456', 'phone_verified_at' => now()]);
    $listing = liveListing(['user_id' => $landlord->id, 'address_line' => 'Plot 12 Great East Rd']);
    $tenant = User::factory()->unverified()->create();

    foreach ([1, 2] as $ignored) {
        $this->actingAs($tenant)->postJson(route('listings.contact', $listing))
            ->assertOk()
            ->assertJsonPath('phone', '+260977123456')
            ->assertJsonPath('address_line', 'Plot 12 Great East Rd')
            ->assertJsonPath('whatsapp_url', fn (string $url) => str_starts_with($url, 'https://wa.me/260977123456?text='));
    }

    expect(Enquiry::count())->toBe(1);
});

test('contact details are not revealed for non-live listings', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->withVerifiedPhone()->create())
        ->postJson(route('listings.contact', $listing))->assertNotFound();
});

test('users can favourite and unfavourite listings', function () {
    $user = User::factory()->create();
    $listing = liveListing();

    $this->actingAs($user)->post(route('favourites.store', $listing))->assertRedirect();
    $this->actingAs($user)->get(route('favourites.index'))
        ->assertInertia(fn ($page) => $page->has('listings', 1));

    $this->actingAs($user)->delete(route('favourites.destroy', $listing));
    expect($user->favouriteListings()->count())->toBe(0);
});

test('an email-unverified user can save a listing as a tenant', function () {
    $user = User::factory()->unverified()->create();
    $listing = liveListing();

    $this->actingAs($user)->post(route('favourites.store', $listing))->assertRedirect();

    expect($user->favouriteListings()->whereKey($listing->id)->exists())->toBeTrue();
});

test('guests cannot favourite', function () {
    $this->post(route('favourites.store', liveListing()))->assertRedirect(route('login'));
});

test('sitemap lists live listings only', function () {
    $live = liveListing();
    $draft = Listing::factory()->create();

    $content = $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();

    expect($content)->toContain(route('listings.show', $live))->not->toContain($draft->slug);
});
