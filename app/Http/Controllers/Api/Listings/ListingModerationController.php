<?php

namespace App\Http\Controllers\Api\Listings;

use App\Enums\ListingStatus;
use App\Http\Requests\Api\Listings\ModerationRequest;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Notifications\WasiokEvent;
use App\Services\Listings\ListingPublication;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ListingModerationController
{
    public function pause(ModerationRequest $request, Listing $listing, ListingPublication $lifecycle): Response
    {
        DB::transaction(function () use ($lifecycle, $listing, $request): void {
            $lifecycle->changeStatus($listing, ListingStatus::Paused, 'moderated');
            AuditLog::record($request->user(), $listing, 'listing.moderated', [
                'reason' => $request->validated('reason'),
            ]);
            $listing->room->property->ownerProfile->user->notify(new WasiokEvent('listing.moderated', 'Un administrador pausó tu anuncio.', $listing->id));
        }, 3);

        return response()->noContent();
    }

    public function clearModeration(Request $request, Listing $listing, ListingPublication $lifecycle): Response
    {
        DB::transaction(function () use ($request, $listing, $lifecycle): void {
            $lifecycle->clearModeration($listing);
            AuditLog::record($request->user(), $listing, 'listing.moderation_cleared');
            $listing->room->property->ownerProfile->user->notify(new WasiokEvent('listing.moderation_cleared', 'Se levantó la moderación de tu anuncio. Puedes volver a publicarlo.', $listing->id));
        }, 3);

        return response()->noContent();
    }
}
