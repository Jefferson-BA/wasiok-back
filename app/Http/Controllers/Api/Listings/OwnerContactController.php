<?php

namespace App\Http\Controllers\Api\Listings;

use App\Http\Requests\Api\Listings\ContactSettingsRequest;
use Illuminate\Http\Response;

class OwnerContactController
{
    public function updateContact(ContactSettingsRequest $request): Response
    {
        $owner = $request->user()->ownerProfile()->firstOrFail();
        $owner->update(['whatsapp_number' => ltrim((string) $request->validated('whatsapp_number'), '+')]);

        return response()->noContent();
    }
}
