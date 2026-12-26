<?php

namespace App\Http\Resources;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'city' => $this->city,
            'district' => $this->district,
            'public_area' => $this->public_area,
            'exact_address' => $this->exact_address,
            'rooms' => $this->whenLoaded('rooms', fn () => $this->rooms->map->only(['id', 'reference', 'size_square_metres'])),
        ];
    }
}
