<?php

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('unverified users are redirected to recommended listings', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('listings.index', ['sort' => 'recommended'], absolute: false));
});

test('verification staff can use the marketplace dashboard as users', function () {
    $verifier = User::factory()->verifier()->create();

    $this->actingAs($verifier)->get(route('dashboard'))
        ->assertRedirect(route('listings.index', ['sort' => 'recommended'], absolute: false));
});

test('admins are redirected to the Filament dashboard', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertRedirect(route('filament.admin.pages.dashboard'));
});

test('Inertia dashboard visits send admins to the Filament dashboard', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $response = $this->withoutMiddleware(HandleInertiaRequests::class)
        ->actingAs($admin)
        ->withHeaders(['X-Inertia' => 'true'])
        ->get(route('dashboard'));

    $response->assertConflict();
    $response->assertHeader('X-Inertia-Location', route('filament.admin.pages.dashboard'));
});
