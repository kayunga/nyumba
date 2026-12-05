<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VerificationRequest;

class VerificationRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isVerifier();
    }

    public function view(User $user, VerificationRequest $request): bool
    {
        return $user->isVerifier() || $request->user_id === $user->id;
    }

    public function update(User $user, VerificationRequest $request): bool
    {
        return $user->isVerifier();
    }
}
