<?php

namespace App\Http\Requests\Api\Documents;

use App\Enums\UtilityKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class DocumentUploadRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max('8mb')],
            'kind' => [$this->route('property') ? 'required' : 'prohibited', Rule::enum(UtilityKind::class)],
        ];
    }
}
