<?php

namespace App\Http\Resources;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Purchase */
class PurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'unit_price_cents' => $this->unit_price_cents,
            'quantity' => $this->quantity,
            'amount_cents' => $this->unit_price_cents * $this->quantity,
            'currency' => $this->currency,
            'contracted_terms' => $this->contracted_terms,
            'confirmed_at' => $this->confirmed_at?->toAtomString(),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map->only([
                'id', 'provider', 'amount_cents', 'currency', 'status', 'confirmed_at',
            ])),
        ];
    }
}
