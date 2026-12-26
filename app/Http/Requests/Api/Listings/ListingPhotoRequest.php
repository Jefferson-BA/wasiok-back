<?php

namespace App\Http\Requests\Api\Listings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class ListingPhotoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('6mb')]];
    }
}
