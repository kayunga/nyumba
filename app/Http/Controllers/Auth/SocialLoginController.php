<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class SocialLoginController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $social = Socialite::driver('google')->user();
        } catch (Throwable) {
            return to_route('login')->withErrors(['email' => __('Google sign-in was cancelled or failed. Please try again.')]);
        }

        $user = User::where('provider', 'google')->where('provider_id', $social->getId())->first()
            ?? User::where('email', $social->getEmail())->first();

        if ($user === null) {
            $user = new User([
                'name' => $social->getName() ?? $social->getNickname() ?? Str::before($social->getEmail(), '@'),
                'email' => $social->getEmail(),
                'password' => Str::random(40),
            ]);
            $user->forceFill(['email_verified_at' => now(), 'consented_at' => now()]);
        }

        $user->forceFill([
            'provider' => 'google',
            'provider_id' => $social->getId(),
            'avatar' => $user->avatar ?? $social->getAvatar(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }
}
