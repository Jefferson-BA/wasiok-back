<?php

namespace App\Services\Listings;

use App\Enums\ListingStatus;
use App\Exceptions\BusinessRule;
use App\Models\Listing;
use App\Models\OwnerProfile;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

class ListingEditor
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $serviceIds
     */
    public function create(Room $room, array $attributes, array $serviceIds): Listing
    {
        $ownerId = $room->property->owner_profile_id;

        return DB::transaction(function () use ($room, $attributes, $serviceIds, $ownerId): Listing {
            OwnerProfile::query()->lockForUpdate()->findOrFail($ownerId);

            if ($room->listing()->exists()) {
                throw new BusinessRule('ROOM_ALREADY_LISTED', 'Este cuarto ya tiene un anuncio.');
            }

            $listing = $room->listing()->create([...$attributes, 'status' => ListingStatus::Draft]);
            $listing->services()->sync($serviceIds);

            return $listing;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $serviceIds
     */
    public function update(Listing $listing, array $attributes, ?array $serviceIds): void
    {
        DB::transaction(function () use ($listing, $attributes, $serviceIds): void {
            $listing->update($attributes);

            if ($serviceIds !== null) {
                $listing->services()->sync($serviceIds);
            }
        });
    }
}
