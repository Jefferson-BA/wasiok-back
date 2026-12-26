<?php

namespace App\Http\Resources;

use App\Models\OwnerDocument;
use Illuminate\Http\Request;

class PendingDocumentResource extends DocumentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $document = $this->resource;
        $profile = $document instanceof OwnerDocument
            ? $document->ownerProfile
            : $document->property->ownerProfile;

        return [
            ...parent::toArray($request),
            'owner' => $profile->user->only(['id', 'name']),
        ];
    }
}
