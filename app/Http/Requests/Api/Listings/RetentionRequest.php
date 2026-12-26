<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;

class RetentionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_ids' => ['required', 'array', 'max:100'],
            'listing_ids.*' => ['integer', 'distinct', 'exists:listings,id'],
        ];
    }
}
