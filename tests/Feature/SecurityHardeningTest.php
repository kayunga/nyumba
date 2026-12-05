<?php

use App\Models\User;

test('sensitive user fields are not exposed in payloads', function () {
    $user = User::factory()->create(['phone' => '+260977123456']);
    $user->forceFill(['national_id' => 'NRC123456/78/1'])->save();

    $array = $user->fresh()->toArray();

    expect($array)->not->toHaveKey('national_id')
        ->and($array)->not->toHaveKey('password')
        ->and($array)->not->toHaveKey('two_factor_secret')
        ->and($array)->not->toHaveKey('provider_id');

    // not fillable
    $user->fill(['national_id' => 'HACKED', 'role' => 'admin', 'phone_verified_at' => now(), 'suspended_at' => null]);
    expect($user->national_id)->toBe('NRC123456/78/1');
});

test('national id is encrypted at rest', function () {
    $user = User::factory()->create();
    $user->forceFill(['national_id' => 'NRC123456/78/1'])->save();

    $raw = DB::table('users')->where('id', $user->id)->value('national_id');

    expect($raw)->not->toBe('NRC123456/78/1')->and(strlen($raw))->toBeGreaterThan(20)
        ->and($user->fresh()->national_id)->toBe('NRC123456/78/1');
});

test('security headers are present', function () {
    $response = $this->get(route('home'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('suspended users cannot log in', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);
    $user->forceFill(['suspended_at' => now()])->save();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->assertGuest();
});
