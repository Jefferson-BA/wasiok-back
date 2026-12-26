<?php

namespace App\Http\Controllers\Api\Listings;

use App\Http\Requests\Api\Listings\ListingWriteRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Models\Room;
use App\Services\Listings\ListingCatalog;
use App\Services\Listings\ListingEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OwnerListingController
{
    public function __construct(private readonly ListingEditor $editor, private readonly ListingCatalog $catalog) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ListingResource::collection($this->catalog->decorate(
            Listing::query()->ownedBy($request->user()->ownerProfile()->firstOrFail()->id),
        )->orderByDesc('id')->paginate());
    }

    public function store(ListingWriteRequest $request): JsonResponse
    {
        $room = Room::query()->findOrFail((int) $request->validated('room_id'));
        Gate::authorize('update', $room->property);

        $listing = $this->editor->create(
            $room,
            $request->safe()->only(['title', 'description', 'monthly_rent_cents']),
            array_values(array_map('intval', $request->validated('service_ids', []))),
        );

        return $this->resource($listing)->response()->setStatusCode(201);
    }

    public function update(ListingWriteRequest $request, Listing $listing): ListingResource
    {
        Gate::authorize('update', $listing);
        $this->editor->update(
            $listing,
            $request->safe()->only(['title', 'description', 'monthly_rent_cents']),
            $request->has('service_ids') ? array_values(array_map('intval', $request->validated('service_ids'))) : null,
        );

        return $this->resource($listing);
    }

    private function resource(Listing $listing): ListingResource
    {
        return new ListingResource($this->catalog->decorate(Listing::query())->findOrFail($listing->id));
    }
}
