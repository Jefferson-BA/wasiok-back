<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;

class ListingWriteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'room_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'exists:rooms,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'monthly_rent_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'service_ids' => ['sometimes', 'array', 'max:20'],
            'service_ids.*' => ['integer', 'distinct', 'exists:services,id'],
        ];
    }
}
