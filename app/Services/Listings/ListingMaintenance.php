<?php

namespace App\Services\Listings;

use App\Enums\BenefitType;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\OwnerProfile;
use App\Notifications\WasiokEvent;
use Illuminate\Support\Facades\DB;

class ListingMaintenance
{
    public function __construct(private readonly PublicationQuota $quota) {}

    public function processOwner(int $ownerId): void
    {
        DB::transaction(function () use ($ownerId): void {
            $owner = OwnerProfile::query()->lockForUpdate()->find($ownerId);

            if (! $owner) {
                return;
            }

            $listings = Listing::query()->ownedBy($ownerId)->where('status', ListingStatus::Published);
            $timestamp = now();

            foreach ((clone $listings)->where('expires_at', '<=', $timestamp)->get() as $listing) {
                $listing->update(['status' => ListingStatus::Expired, 'retention_priority' => null]);
                $owner->user->notify(new WasiokEvent('listing.expired', 'Tu anuncio venció.', $listing->id));
            }

            $active = (clone $listings)->where('expires_at', '>', $timestamp)
                ->orderByRaw('CASE WHEN retention_priority IS NULL THEN 1 ELSE 0 END')
                ->orderBy('retention_priority')->orderBy('published_at')->orderBy('id')->get();
            $capacity = $this->quota->capacity($ownerId);

            foreach ($active->slice($capacity) as $listing) {
                $listing->update(['status' => ListingStatus::Paused, 'pause_reason' => 'quota_expired', 'retention_priority' => null]);
                $owner->user->notify(new WasiokEvent('quota.listing_paused', 'Un anuncio se pausó porque venció tu cupo.', $listing->id));
            }

            foreach ($active->take($capacity) as $listing) {
                if (! $listing->reminder_sent_at && $listing->reminder_due_at?->lte($timestamp)) {
                    $listing->update(['reminder_sent_at' => $timestamp]);
                    $owner->user->notify(new WasiokEvent('listing.reminder', 'Confirma la disponibilidad para renovar tu anuncio.', $listing->id));
                }
            }

            $expiring = $this->quota->activeBenefits($ownerId)
                ->whereIn('type', [BenefitType::ExtraSlot, BenefitType::PublicationLimit])
                ->whereNull('expiry_notified_at')->where('expires_at', '<=', $timestamp->copy()->addDays(2))->get();

            foreach ($expiring as $benefit) {
                $benefit->update(['expiry_notified_at' => $timestamp]);
                $owner->user->notify(new WasiokEvent('quota.expiring', 'Tu cupo adicional vence pronto. Elige qué anuncios conservar.', $benefit->id));
            }
        }, 3);
    }
}
