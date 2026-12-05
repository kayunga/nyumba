<?php

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Filament\PanelRegistry;

test('an email-verified user can report a listing', function () {
    $listing = Listing::factory()->unverified()->create();
    $reporter = User::factory()->create();

    $this->actingAs($reporter)
        ->post(route('listings.report', $listing), ['reason' => 'scam', 'details' => 'asks for deposit upfront'])
        ->assertRedirect();

    $report = Report::query()->where('listing_id', $listing->id)->firstOrFail();
    expect($report->reporter_id)->toBe($reporter->id)
        ->and($report->status->value)->toBe('open');
});

test('reporting requires an authenticated email-verified user', function () {
    $listing = Listing::factory()->unverified()->create();

    $this->post(route('listings.report', $listing), ['reason' => 'scam'])
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('listings.report', $listing), ['reason' => 'scam'])
        ->assertRedirect(route('verification.notice'));

    expect(Report::count())->toBe(0);
});

test('reporting requires a valid reason and a live listing', function () {
    $listing = Listing::factory()->unverified()->create();
    $reporter = User::factory()->create();
    $this->actingAs($reporter)
        ->post(route('listings.report', $listing), ['reason' => 'nonsense'])
        ->assertSessionHasErrors('reason');

    $draft = Listing::factory()->create();
    $this->actingAs($reporter)
        ->post(route('listings.report', $draft), ['reason' => 'scam'])
        ->assertNotFound();
});

test('a landlord cannot review or moderate reports', function () {
    // moderation happens in Filament; the model/service is admin-only there. Landlord has no panel access.
    $landlord = User::factory()->create();
    expect($landlord->canAccessPanel(app(PanelRegistry::class)->get('admin')))->toBeFalse();
});
