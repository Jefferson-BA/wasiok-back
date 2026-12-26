<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;

class ListingSearchRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'district' => ['sometimes', 'string', 'max:100'],
            'min_rent_cents' => ['sometimes', 'integer', 'min:0'],
            'max_rent_cents' => ['sometimes', 'integer', 'min:0', ...($this->filled('min_rent_cents') ? ['gte:min_rent_cents'] : [])],
            'services' => ['sometimes', 'array', 'max:12'],
            'services.*' => ['integer', 'distinct', 'exists:services,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
