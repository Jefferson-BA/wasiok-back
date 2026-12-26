<?php

namespace App\Services\Billing;

use App\Enums\PurchaseStatus;
use App\Exceptions\BusinessRule;
use App\Models\OwnerProfile;
use App\Models\Plan;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Checkout
{
    public function start(OwnerProfile $owner, string $planCode, int $quantity, string $key): Purchase
    {
        return DB::transaction(function () use ($owner, $planCode, $quantity, $key): Purchase {
            $lockedOwner = OwnerProfile::query()->lockForUpdate()->findOrFail($owner->id);
            $existing = $lockedOwner->purchases()->where('idempotency_key', $key)->first();

            if ($existing) {
                if (($existing->contracted_terms['code'] ?? null) !== $planCode || $existing->quantity !== $quantity) {
                    throw new BusinessRule('IDEMPOTENCY_KEY_CONFLICT', 'Esa clave corresponde a otra compra.');
                }

                return $existing;
            }

            $plan = Plan::query()->where('code', $planCode)->where('is_active', true)->firstOrFail();

            if ($plan->price_cents < 1 || ($quantity !== 1 && ! $plan->extra_slots)) {
                throw new BusinessRule('PLAN_NOT_PURCHASABLE', 'El plan o la cantidad no están disponibles para compra.', 422);
            }

            return $lockedOwner->purchases()->create([
                'plan_id' => $plan->id,
                'reference' => (string) Str::uuid(),
                'idempotency_key' => $key,
                'unit_price_cents' => $plan->price_cents,
                'quantity' => $quantity,
                'currency' => 'PEN',
                'status' => PurchaseStatus::Pending,
                'contracted_terms' => $plan->only([
                    'code', 'name', 'duration_days', 'publication_limit', 'extra_slots', 'featured_slots', 'includes_verified_badge',
                ]),
            ]);
        }, 3);
    }
}
