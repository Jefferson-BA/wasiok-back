<?php

namespace App\Services\Payments;

final readonly class PaymentConfirmation
{
    public function __construct(
        public string $provider,
        public string $reference,
        public int $amount,
        public string $currency,
    ) {}
}
