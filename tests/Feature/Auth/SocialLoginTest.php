<?php

use App\Enums\Role;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;

function fakeGoogleUser(string $email = 'new@example.com'): void
{
    $social = (new SocialUser)->map(['id' => 'g-123', 'name' => 'Grace Banda', 'email' => $email, 'avatar' => 'https://img.test/a.png']);

    Socialite::fake('google', $social);
}

test('google callback creates a consenting tenant account and logs them in', function () {
    fakeGoogleUser();

    $this->get(route('social.callback'))->assertRedirect(route('dashboard'));

    $user = User::where('email', 'new@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe(Role::User)
        ->and($user->provider_id)->toBe('g-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->consented_at)->not->toBeNull();
});

test('google login links to an existing account with the same email without changing its role', function () {
    $existing = User::factory()->create(['email' => 'new@example.com']);
    fakeGoogleUser();

    $this->get(route('social.callback'));

    $this->assertAuthenticatedAs($existing);
    expect(User::count())->toBe(1)->and($existing->fresh()->provider)->toBe('google')
        ->and($existing->fresh()->role)->toBe(Role::User);
});

test('the login page redirects to google', function () {
    Socialite::fake('google');

    $this->get(route('social.redirect'))->assertRedirect();
});

test('email registration requires consent', function () {
    $payload = ['name' => 'A B', 'email' => 'ab@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

    $this->post(route('register.store'), $payload)->assertSessionHasErrors('consent');
    $this->post(route('register.store'), $payload + ['consent' => '1']);

    expect(User::firstWhere('email', 'ab@example.com')->consented_at)->not->toBeNull();
});
