<?php

namespace App\Http\Requests\Api\Properties;

use Illuminate\Foundation\Http\FormRequest;

class PropertyRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'public_area' => ['required', 'string', 'max:160'],
            'exact_address' => ['required', 'string', 'max:500'],
        ];
    }
}
