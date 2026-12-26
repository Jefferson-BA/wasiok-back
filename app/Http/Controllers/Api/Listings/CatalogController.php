<?php

namespace App\Http\Controllers\Api\Listings;

use App\Http\Requests\Api\Listings\ListingSearchRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Models\Service;
use App\Services\Listings\ListingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController
{
    public function index(ListingSearchRequest $request, ListingCatalog $catalog): AnonymousResourceCollection
    {
        $data = $request->validated();
        $query = $catalog->visible();

        if (! empty($data['q'])) {
            $query->where(fn ($matches) => $matches->whereLike('title', '%'.$data['q'].'%')
                ->orWhereLike('description', '%'.$data['q'].'%'));
        }

        foreach (['city', 'district'] as $field) {
            if (isset($data[$field])) {
                $query->whereHas('room.property', fn ($property) => $property->where($field, $data[$field]));
            }
        }

        foreach (['min_rent_cents' => '>=', 'max_rent_cents' => '<='] as $field => $operator) {
            if (isset($data[$field])) {
                $query->where('monthly_rent_cents', $operator, $data[$field]);
            }
        }

        foreach ($data['services'] ?? [] as $serviceId) {
            $query->whereHas('services', fn ($services) => $services->whereKey($serviceId));
        }

        return ListingResource::collection($query->orderByDesc('featured')->orderByDesc('published_at')
            ->orderByDesc('id')->paginate((int) ($data['per_page'] ?? 15))->withQueryString());
    }

    public function show(Listing $listing, ListingCatalog $catalog): ListingResource
    {
        return new ListingResource($catalog->visible()->findOrFail($listing->id));
    }

    public function services(): JsonResponse
    {
        return response()->json(['data' => Service::query()->orderBy('name')->get(['id', 'code', 'name'])]);
    }
}
