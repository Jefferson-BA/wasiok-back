<?php

namespace App\Http\Requests\Api\Billing;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'plan_code' => ['required', 'string', 'max:50'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'idempotency_key' => ['required', 'uuid'],
            'amount_cents' => ['prohibited'],
            'unit_price_cents' => ['prohibited'],
        ];
    }
}
