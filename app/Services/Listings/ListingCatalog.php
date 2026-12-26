<?php

namespace App\Services\Listings;

use App\Enums\BenefitType;
use App\Enums\DocumentStatus;
use App\Enums\ListingStatus;
use App\Enums\PurchaseStatus;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;

class ListingCatalog
{
    /** @return Builder<Listing> */
    public function visible(): Builder
    {
        return $this->decorate(Listing::query())
            ->where('status', ListingStatus::Published)
            ->where('expires_at', '>', now())
            ->whereHas('room.property.ownerProfile.user', fn ($query) => $query->whereNull('suspended_at'))
            ->whereHas('room.property.ownerProfile.latestDocument', fn ($query) => $query->where('status', DocumentStatus::Approved))
            ->whereHas('room.property.latestDocument', fn ($query) => $query->where('status', DocumentStatus::Approved));
    }

    /** @param Builder<Listing> $query
     * @return Builder<Listing>
     */
    public function decorate(Builder $query): Builder
    {
        return $query->with([
            'services',
            'photos' => fn ($photos) => $photos->orderBy('position'),
            'room.property.ownerProfile' => fn ($owners) => $owners->withExists([
                'benefits as verified' => fn ($benefits) => $benefits->where('type', BenefitType::VerifiedBadge)
                    ->where('starts_at', '<=', now())->whereNull('revoked_at')
                    ->where(fn ($valid) => $valid->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->whereHas('purchase', fn ($purchases) => $purchases->where('status', PurchaseStatus::Confirmed)),
            ]),
        ])->withExists([
            'features as featured' => fn ($features) => $features->whereHas('ownerBenefit', fn ($benefits) => $benefits
                ->where('type', BenefitType::FeaturedListing)->where('starts_at', '<=', now())
                ->where('expires_at', '>', now())->whereNull('revoked_at')
                ->whereHas('purchase', fn ($purchases) => $purchases->where('status', PurchaseStatus::Confirmed))),
        ]);
    }
}
