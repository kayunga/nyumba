<?php

use App\Models\User;
use App\Services\Sms\SmsSender;
use App\Support\ZambianPhone;

beforeEach(function () {
    $this->sent = [];
    $sent = &$this->sent;
    $this->app->instance(SmsSender::class, new class($sent) implements SmsSender
    {
        public function __construct(public array &$sent) {}

        public function send(string $phone, string $message): void
        {
            $this->sent[] = [$phone, $message];
        }
    });
});

function sentCode(array $sent): string
{
    preg_match('/\b(\d{6})\b/', end($sent)[1], $matches);

    return $matches[1];
}

test('zambian phone numbers are normalised', function (string $input, ?string $expected) {
    expect(ZambianPhone::normalize($input))->toBe($expected);
})->with([
    ['0977 123 456', '+260977123456'],
    ['+260 977-123-456', '+260977123456'],
    ['260961234567', '+260961234567'],
    ['0123456', null],
    ['+254712345678', null],
]);

test('a user verifies their phone with the code sent by sms', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('phone.send'), ['phone' => '0977123456'])->assertSessionHasNoErrors();
    expect($this->sent[0][0])->toBe('+260977123456');

    $this->actingAs($user)->post(route('phone.verify'), ['code' => sentCode($this->sent)])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->phone)->toBe('+260977123456')->and($user->phone_verified_at)->not->toBeNull();
});

test('a wrong code is rejected and the code is invalidated after too many attempts', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('phone.send'), ['phone' => '0977123456']);
    $real = sentCode($this->sent);
    $wrong = $real === '000000' ? '111111' : '000000';

    foreach (range(1, config('sms.otp.max_attempts')) as $ignored) {
        $this->actingAs($user)->post(route('phone.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
    }

    $this->actingAs($user)->post(route('phone.verify'), ['code' => $real])->assertSessionHasErrors('code');
    expect($user->fresh()->phone_verified_at)->toBeNull();
});

test('an invalid phone number is rejected', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('phone.send'), ['phone' => '12345'])
        ->assertSessionHasErrors('phone');

    expect($this->sent)->toBeEmpty();
});

test('a number already verified by another user cannot be claimed', function () {
    User::factory()->create()->forceFill(['phone' => '+260977123456', 'phone_verified_at' => now()])->save();

    $this->actingAs(User::factory()->create())
        ->post(route('phone.send'), ['phone' => '0977123456'])
        ->assertSessionHasErrors('phone');

    expect($this->sent)->toBeEmpty();
});
