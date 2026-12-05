<?php

namespace App\Services\Payments;

readonly class PaymentResult
{
    public function __construct(
        public bool $success,
        public string $providerReference,
        public ?string $message = null,
    ) {}
}
