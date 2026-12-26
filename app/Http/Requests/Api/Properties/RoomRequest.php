<?php

namespace App\Http\Requests\Api\Properties;

use Illuminate\Foundation\Http\FormRequest;

class RoomRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:80'],
            'size_square_metres' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
