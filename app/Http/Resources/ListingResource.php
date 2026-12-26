<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Listing */
class ListingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $property = $this->room->property;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'monthly_rent_cents' => $this->monthly_rent_cents,
            'currency' => 'PEN',
            'status' => $this->status->value,
            'city' => $property->city,
            'district' => $property->district,
            'public_area' => $property->public_area,
            'size_square_metres' => $this->room->size_square_metres,
            'services' => $this->services->map->only(['id', 'code', 'name'])->values(),
            'photos' => $this->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'position' => $photo->position,
                'url' => route($request->routeIs('api.v1.owner.*') ? 'api.v1.owner.photos.show' : 'api.v1.photos.show', [$this->id, $photo->id], false),
            ])->values(),
            'published_at' => $this->published_at?->toAtomString(),
            'expires_at' => $this->expires_at?->toAtomString(),
            'featured' => (bool) $this->getAttribute('featured'),
            'verified' => (bool) $property->ownerProfile->getAttribute('verified'),
            'room_id' => $this->when($request->routeIs('api.v1.owner.*'), $this->room_id),
            'pause_reason' => $this->when($request->routeIs('api.v1.owner.*'), $this->pause_reason),
        ];
    }
}
