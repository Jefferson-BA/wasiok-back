<?php

namespace App\Services\Listings;

use App\Exceptions\BusinessRule;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ListingContact
{
    public function __construct(private readonly ListingCatalog $catalog) {}

    public function urlFor(User $tenant, Listing $listing): string
    {
        return DB::transaction(function () use ($tenant, $listing): string {
            $locked = $this->catalog->visible()->lockForUpdate()->find($listing->id);

            if (! $locked) {
                throw new BusinessRule('LISTING_NOT_ACTIVE', 'Este anuncio ya no está disponible.');
            }

            $number = $locked->room->property->ownerProfile->whatsapp_number;

            if (! is_string($number) || ! preg_match('/^[1-9][0-9]{7,14}$/D', $number)) {
                throw new BusinessRule('CONTACT_UNAVAILABLE', 'El propietario no ha configurado WhatsApp.');
            }

            $locked->whatsappClicks()->create(['user_id' => $tenant->id, 'clicked_at' => now()]);

            return 'https://wa.me/'.$number;
        }, 3);
    }
}
