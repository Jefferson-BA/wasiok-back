<?php

namespace App\Http\Controllers\Api\Listings;

use App\Http\Requests\Api\Listings\RetentionRequest;
use App\Services\Listings\PublicationQuota;
use Illuminate\Http\Response;

class ListingRetentionController
{
    public function retention(RetentionRequest $request, PublicationQuota $quota): Response
    {
        $quota->chooseRetention(
            $request->user()->ownerProfile()->firstOrFail(),
            array_values(array_map('intval', $request->validated('listing_ids'))),
        );

        return response()->noContent();
    }
}
