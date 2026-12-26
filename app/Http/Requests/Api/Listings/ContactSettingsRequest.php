<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;

class ContactSettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'whatsapp_number' => ['required', 'regex:/^\+?[1-9][0-9]{7,14}$/D'],
        ];
    }
}
