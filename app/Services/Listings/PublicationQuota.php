<?php

namespace App\Services\Listings;

use App\Enums\BenefitType;
use App\Enums\ListingStatus;
use App\Enums\PurchaseStatus;
use App\Exceptions\BusinessRule;
use App\Models\Listing;
use App\Models\OwnerBenefit;
use App\Models\OwnerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PublicationQuota
{
    /** @return Builder<OwnerBenefit> */
    public function activeBenefits(int $ownerId): Builder
    {
        return OwnerBenefit::query()
            ->whereHas('purchase', fn ($query) => $query->where('owner_profile_id', $ownerId)->where('status', PurchaseStatus::Confirmed))
            ->where('starts_at', '<=', now())
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function capacity(int $ownerId): int
    {
        $benefits = $this->activeBenefits($ownerId);

        return max(2, (int) (clone $benefits)->where('type', BenefitType::PublicationLimit)->max('quantity'))
            + (int) $benefits->where('type', BenefitType::ExtraSlot)->sum('quantity');
    }

    /** @param list<int> $listingIds */
    public function chooseRetention(OwnerProfile $owner, array $listingIds): void
    {
        DB::transaction(function () use ($owner, $listingIds): void {
            OwnerProfile::query()->lockForUpdate()->findOrFail($owner->id);
            $active = Listing::query()->ownedBy($owner->id)->where('status', ListingStatus::Published)->where('expires_at', '>', now());

            if ((clone $active)->whereKey($listingIds)->count() !== count($listingIds)) {
                throw new BusinessRule('INVALID_RETENTION_CHOICE', 'Selecciona únicamente tus anuncios activos.', 422);
            }

            (clone $active)->update(['retention_priority' => null]);

            foreach ($listingIds as $priority => $id) {
                (clone $active)->whereKey($id)->update(['retention_priority' => $priority + 1]);
            }
        }, 3);
    }
}
