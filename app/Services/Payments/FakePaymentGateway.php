<?php

namespace App\Services\Payments;

use Illuminate\Support\Str;

/**
 * Sandbox gateway. Charges always succeed unless PAYMENTS_FAKE_FAIL=true or
 * the amount is exactly 666 (handy for exercising the refund path in tests).
 */
class FakePaymentGateway implements PaymentGateway
{
    public function charge(array $params): PaymentResult
    {
        $fail = config('payments.fake_fail', false) || $params['amount'] === 66600;

        return new PaymentResult(! $fail, 'fake_'.Str::uuid()->toString(), $fail ? 'Sandbox decline' : null);
    }

    public function refund(string $providerReference, int $amount): PaymentResult
    {
        return new PaymentResult(true, 'fake_refund_'.Str::uuid()->toString());
    }
}
