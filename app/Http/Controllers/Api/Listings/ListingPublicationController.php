<?php

namespace App\Http\Controllers\Api\Listings;

use App\Enums\ListingStatus;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Services\Listings\ListingCatalog;
use App\Services\Listings\ListingPublication;
use Illuminate\Support\Facades\Gate;

class ListingPublicationController
{
    public function __construct(private readonly ListingPublication $lifecycle, private readonly ListingCatalog $catalog) {}

    public function publish(Listing $listing): ListingResource
    {
        Gate::authorize('update', $listing);

        return $this->resource($this->lifecycle->publish($listing, false));
    }

    public function renew(Listing $listing): ListingResource
    {
        Gate::authorize('update', $listing);

        return $this->resource($this->lifecycle->publish($listing, true));
    }

    public function pause(Listing $listing): ListingResource
    {
        Gate::authorize('update', $listing);

        return $this->resource($this->lifecycle->changeStatus($listing, ListingStatus::Paused, 'owner'));
    }

    public function rent(Listing $listing): ListingResource
    {
        Gate::authorize('update', $listing);

        return $this->resource($this->lifecycle->changeStatus($listing, ListingStatus::Rented, 'owner'));
    }

    private function resource(Listing $listing): ListingResource
    {
        return new ListingResource($this->catalog->decorate(Listing::query())->findOrFail($listing->id));
    }
}
