<?php

namespace App\Services\Listings;

use App\Enums\DocumentStatus;
use App\Enums\ListingStatus;
use App\Exceptions\BusinessRule;
use App\Models\ApplicationSetting;
use App\Models\Listing;
use App\Models\OwnerProfile;
use Illuminate\Support\Facades\DB;

class ListingPublication
{
    public function __construct(private readonly PublicationQuota $quota) {}

    public function publish(Listing $listing, bool $renew): Listing
    {
        $ownerId = $listing->room->property->owner_profile_id;

        return DB::transaction(function () use ($listing, $renew, $ownerId): Listing {
            $owner = OwnerProfile::query()->lockForUpdate()->findOrFail($ownerId);
            $current = Listing::query()->ownedBy($owner->id)->lockForUpdate()->findOrFail($listing->id);
            $property = $current->room->property;

            if ($owner->user->suspended_at) {
                throw new BusinessRule('ACCOUNT_SUSPENDED', 'La cuenta está suspendida.', 403);
            }

            if ($owner->latestDocument?->status !== DocumentStatus::Approved || $property->latestDocument?->status !== DocumentStatus::Approved) {
                throw new BusinessRule('DOCUMENTS_REQUIRED', 'El DNI y el recibo vigente del inmueble deben estar aprobados.');
            }

            $allowed = $renew
                ? [ListingStatus::Published, ListingStatus::Expired]
                : [ListingStatus::Draft, ListingStatus::Paused, ListingStatus::Expired];

            if (! in_array($current->status, $allowed, true) || $current->pause_reason === 'moderated') {
                throw new BusinessRule('INVALID_LISTING_STATE', 'El estado del anuncio no permite esta operación.');
            }

            $active = Listing::query()->ownedBy($owner->id)
                ->where('status', ListingStatus::Published)->where('expires_at', '>', now())
                ->whereKeyNot($current->id)->count();

            if ($active >= $this->quota->capacity($owner->id)) {
                throw new BusinessRule('PUBLICATION_LIMIT_REACHED', 'Alcanzaste el cupo de publicaciones activas.');
            }

            $timestamp = now();
            $settings = ApplicationSetting::query()->where('key', 'listings.availability')->first()?->value;
            $current->update([
                'status' => ListingStatus::Published,
                'pause_reason' => null,
                'published_at' => $renew && $current->published_at ? $current->published_at : $timestamp,
                'availability_confirmed_at' => $timestamp,
                'reminder_due_at' => $timestamp->copy()->addDays((int) ($settings['reminder_day'] ?? 12)),
                'reminder_sent_at' => null,
                'expires_at' => $timestamp->copy()->addDays((int) ($settings['expiry_days'] ?? 14)),
            ]);

            return $current;
        }, 3);
    }

    public function changeStatus(Listing $listing, ListingStatus $status, string $reason): Listing
    {
        $ownerId = $listing->room->property->owner_profile_id;

        return DB::transaction(function () use ($listing, $status, $reason, $ownerId): Listing {
            $owner = OwnerProfile::query()->lockForUpdate()->findOrFail($ownerId);
            $current = Listing::query()->ownedBy($owner->id)->lockForUpdate()->findOrFail($listing->id);

            if ($reason !== 'moderated' && ($current->pause_reason === 'moderated'
                || ! in_array($current->status, [ListingStatus::Published, ListingStatus::Paused, ListingStatus::Expired], true))) {
                throw new BusinessRule('INVALID_LISTING_STATE', 'El estado del anuncio no permite esta operación.');
            }

            $current->update(['status' => $status, 'pause_reason' => $status === ListingStatus::Paused ? $reason : null]);

            return $current;
        }, 3);
    }

    public function clearModeration(Listing $listing): Listing
    {
        $ownerId = $listing->room->property->owner_profile_id;

        return DB::transaction(function () use ($ownerId, $listing): Listing {
            OwnerProfile::query()->lockForUpdate()->findOrFail($ownerId);
            $current = Listing::query()->ownedBy($ownerId)->lockForUpdate()->findOrFail($listing->id);

            if ($current->status !== ListingStatus::Paused || $current->pause_reason !== 'moderated') {
                throw new BusinessRule('INVALID_LISTING_STATE', 'El anuncio no está pausado por moderación.');
            }

            $current->update(['pause_reason' => 'moderation_cleared']);

            return $current;
        }, 3);
    }
}
