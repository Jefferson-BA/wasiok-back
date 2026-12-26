<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;

class ModerationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
