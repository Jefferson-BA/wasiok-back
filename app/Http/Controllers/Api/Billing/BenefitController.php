<?php

namespace App\Http\Controllers\Api\Billing;

use App\Services\Listings\PublicationQuota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BenefitController
{
    public function benefits(Request $request, PublicationQuota $lifecycle): JsonResponse
    {
        $ownerId = $request->user()->ownerProfile()->firstOrFail()->id;
        $benefits = $lifecycle->activeBenefits($ownerId)->with('featuredListing')->orderBy('id')->get()->map(fn ($benefit) => [
            ...$benefit->only(['id', 'type', 'quantity', 'starts_at', 'expires_at']),
            'listing_id' => $benefit->featuredListing?->listing_id,
        ]);

        return response()->json(['data' => ['publication_capacity' => $lifecycle->capacity($ownerId), 'benefits' => $benefits]]);
    }
}
