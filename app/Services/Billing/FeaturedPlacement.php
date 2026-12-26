<?php

namespace App\Services\Billing;

use App\Enums\BenefitType;
use App\Enums\ListingStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\BusinessRule;
use App\Models\Listing;
use App\Models\OwnerBenefit;
use App\Models\OwnerProfile;
use Illuminate\Support\Facades\DB;

class FeaturedPlacement
{
    public function feature(OwnerProfile $owner, Listing $listing, int $benefitId): OwnerBenefit
    {
        return DB::transaction(function () use ($owner, $listing, $benefitId): OwnerBenefit {
            OwnerProfile::query()->lockForUpdate()->findOrFail($owner->id);
            $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if ($current->room->property->owner_profile_id !== $owner->id) {
                abort(403);
            }

            if ($current->status !== ListingStatus::Published || ! $current->expires_at?->isFuture()) {
                throw new BusinessRule('LISTING_NOT_ACTIVE', 'Solo puedes destacar un anuncio activo.');
            }

            $benefit = OwnerBenefit::query()->whereHas('purchase', fn ($query) => $query
                ->where('owner_profile_id', $owner->id)->where('status', PurchaseStatus::Confirmed))
                ->where('type', BenefitType::FeaturedListing)->whereNull('revoked_at')
                ->where('starts_at', '<=', now())->where('expires_at', '>', now())
                ->lockForUpdate()->find($benefitId);

            if (! $benefit) {
                throw new BusinessRule('FEATURE_BENEFIT_REQUIRED', 'El beneficio destacado no está vigente.');
            }

            $benefit->featuredListing()->updateOrCreate([], ['listing_id' => $current->id]);

            return $benefit;
        }, 3);
    }
}
