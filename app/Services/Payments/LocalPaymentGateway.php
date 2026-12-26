<?php

namespace App\Services\Payments;

use App\Exceptions\BusinessRule;
use App\Models\Purchase;

class LocalPaymentGateway implements PaymentGateway
{
    public function confirm(Purchase $purchase): PaymentConfirmation
    {
        if (! app()->environment('local', 'testing') || config('wasiok.payment_driver') !== 'local') {
            throw new BusinessRule('PAYMENTS_DISABLED', 'Los cobros de prueba no están habilitados.', 503);
        }

        return new PaymentConfirmation(
            'local',
            'local-'.$purchase->reference,
            $purchase->unit_price_cents * $purchase->quantity,
            $purchase->currency,
        );
    }
}
