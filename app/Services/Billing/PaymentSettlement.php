<?php

namespace App\Services\Billing;

use App\Enums\BenefitType;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\BusinessRule;
use App\Models\OwnerProfile;
use App\Models\Purchase;
use App\Notifications\WasiokEvent;
use App\Services\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;

class PaymentSettlement
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function confirm(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase): Purchase {
            $owner = OwnerProfile::query()->lockForUpdate()->findOrFail($purchase->owner_profile_id);
            $locked = $owner->purchases()->lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status === PurchaseStatus::Confirmed) {
                return $locked->load('payments');
            }

            if ($locked->status !== PurchaseStatus::Pending) {
                throw new BusinessRule('INVALID_PURCHASE_STATE', 'La compra no admite confirmaciones.');
            }

            $confirmation = $this->gateway->confirm($locked);

            if ($confirmation->amount !== $locked->unit_price_cents * $locked->quantity
                || $confirmation->currency !== $locked->currency) {
                throw new BusinessRule('PAYMENT_MISMATCH', 'La confirmación no coincide con la compra.');
            }

            $timestamp = now();
            $locked->payments()->create([
                'amount_cents' => $confirmation->amount,
                'currency' => $confirmation->currency,
                'provider' => $confirmation->provider,
                'provider_reference' => $confirmation->reference,
                'status' => PaymentStatus::Confirmed,
                'confirmed_at' => $timestamp,
            ]);

            $terms = $locked->contracted_terms;
            $days = (int) ($terms['duration_days'] ?? 0);
            $expiry = $days > 0 ? $timestamp->copy()->addDays($days) : null;

            $quantities = [
                BenefitType::VerifiedBadge->value => (int) (bool) ($terms['includes_verified_badge'] ?? false),
                BenefitType::PublicationLimit->value => (int) ($terms['publication_limit'] ?? 0),
                BenefitType::ExtraSlot->value => (int) ($terms['extra_slots'] ?? 0) * $locked->quantity,
                BenefitType::FeaturedListing->value => (int) ($terms['featured_slots'] ?? 0),
            ];

            foreach (array_filter($quantities) as $type => $quantity) {
                $locked->benefits()->create([
                    'type' => $type,
                    'quantity' => $quantity,
                    'starts_at' => $timestamp,
                    'expires_at' => $type === BenefitType::VerifiedBadge->value ? null : $expiry,
                ]);
            }

            $locked->update(['status' => PurchaseStatus::Confirmed, 'confirmed_at' => $timestamp]);
            $owner->user->notify(new WasiokEvent('payment.confirmed', 'Tu pago fue confirmado.', $locked->id));

            return $locked->load('payments');
        }, 3);
    }
}
