<?php

namespace App\Http\Resources;

use App\Models\OwnerDocument;
use App\Models\PropertyDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OwnerDocument */
class DocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $document = $this->resource;
        $propertyDocument = $document instanceof PropertyDocument;

        return [
            'id' => $this->id,
            'type' => $propertyDocument ? $document->kind->value : 'dni',
            'scope' => $propertyDocument ? 'property' : 'identity',
            'property_id' => $propertyDocument ? $document->property_id : null,
            'revision' => $this->revision,
            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'revocation_reason' => $this->revocation_reason,
            'reviewed_at' => $this->reviewed_at?->toAtomString(),
            'created_at' => $this->created_at?->toAtomString(),
        ];
    }
}
