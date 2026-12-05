<?php

namespace App\Services\Sms;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PhoneOtpService
{
    public function __construct(private readonly SmsSender $sms) {}

    /**
     * Send a one-time code to the phone. The code is stored hashed in the cache
     * (Redis in production), so the app stays stateless.
     */
    public function send(User $user, string $phone): void
    {
        $alreadyClaimed = User::query()
            ->where('phone', $phone)
            ->whereNotNull('phone_verified_at')
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($alreadyClaimed) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already verified on another account.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttl = now()->addMinutes(config('sms.otp.ttl_minutes'));

        Cache::put($this->key($user), [
            'phone' => $phone,
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], $ttl);

        $this->sms->send($phone, "Your Nyumba verification code is {$code}. It expires in ".config('sms.otp.ttl_minutes').' minutes.');
    }

    /**
     * Check the code and, if correct, mark the user's phone as verified.
     */
    public function verify(User $user, string $code): void
    {
        $pending = Cache::get($this->key($user));

        if ($pending === null) {
            throw ValidationException::withMessages(['code' => 'This code has expired. Request a new one.']);
        }

        if ($pending['attempts'] >= config('sms.otp.max_attempts')) {
            Cache::forget($this->key($user));

            throw ValidationException::withMessages(['code' => 'Too many incorrect attempts. Request a new code.']);
        }

        if (! Hash::check($code, $pending['hash'])) {
            $pending['attempts']++;
            Cache::put($this->key($user), $pending, now()->addMinutes(config('sms.otp.ttl_minutes')));

            throw ValidationException::withMessages(['code' => 'That code is incorrect.']);
        }

        Cache::forget($this->key($user));

        $user->forceFill([
            'phone' => $pending['phone'],
            'phone_verified_at' => now(),
        ])->save();
    }

    private function key(User $user): string
    {
        return 'phone-otp:'.$user->getKey();
    }
}
