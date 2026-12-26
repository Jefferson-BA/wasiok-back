<?php

namespace App\Http\Controllers\Api\Listings;

use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Services\Listings\ListingCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FavoriteController
{
    public function index(Request $request, ListingCatalog $catalog): AnonymousResourceCollection
    {
        $tenant = $request->user()->tenantProfile()->firstOrFail();

        return ListingResource::collection($catalog->visible()
            ->whereHas('favorites', fn ($favorite) => $favorite->where('tenant_profile_id', $tenant->id))
            ->orderByDesc('id')->paginate());
    }

    public function store(Request $request, Listing $listing, ListingCatalog $catalog): Response
    {
        $catalog->visible()->findOrFail($listing->id);
        $request->user()->tenantProfile()->firstOrFail()->favorites()->firstOrCreate(['listing_id' => $listing->id]);

        return response()->noContent();
    }

    public function destroy(Request $request, Listing $listing): Response
    {
        $request->user()->tenantProfile()->firstOrFail()->favorites()->where('listing_id', $listing->id)->delete();

        return response()->noContent();
    }
}
