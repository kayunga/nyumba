<?php

namespace App\Services\Payments;

interface PaymentGateway
{
    /**
     * Charge a customer. Amount is in minor units of the currency (cents for ZMW).
     *
     * @param  array{amount: int, currency: string, reference: string, customer_phone?: ?string, description: string}  $params
     */
    public function charge(array $params): PaymentResult;

    /**
     * Refund a previously paid charge, referenced by its provider reference.
     */
    public function refund(string $providerReference, int $amount): PaymentResult;
}
