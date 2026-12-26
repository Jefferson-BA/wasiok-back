<?php

namespace App\Http\Controllers\Api\Billing;

use App\Http\Requests\Api\Billing\FeaturedRequest;
use App\Models\Listing;
use App\Services\Billing\FeaturedPlacement;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class FeaturedListingController
{
    public function feature(FeaturedRequest $request, FeaturedPlacement $placement): JsonResponse
    {
        $listing = Listing::query()->findOrFail((int) $request->validated('listing_id'));
        Gate::authorize('update', $listing);
        $benefit = $placement->feature(
            $request->user()->ownerProfile()->firstOrFail(), $listing, (int) $request->validated('benefit_id'),
        );

        return response()->json(['data' => ['benefit_id' => $benefit->id, 'listing_id' => $listing->id]]);
    }
}
