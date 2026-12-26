<?php

namespace App\Services\Payments;

use App\Models\Purchase;

interface PaymentGateway
{
    public function confirm(Purchase $purchase): PaymentConfirmation;
}
