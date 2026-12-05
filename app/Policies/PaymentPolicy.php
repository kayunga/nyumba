<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Admin], true);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id || $user->role === Role::Admin;
    }
}
