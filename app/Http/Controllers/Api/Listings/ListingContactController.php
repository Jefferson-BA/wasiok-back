<?php

namespace App\Http\Controllers\Api\Listings;

use App\Models\Listing;
use App\Services\Listings\ListingContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingContactController
{
    public function contact(Request $request, Listing $listing, ListingContact $contact): JsonResponse
    {
        return response()->json(['data' => ['url' => $contact->urlFor($request->user(), $listing)]]);
    }
}
