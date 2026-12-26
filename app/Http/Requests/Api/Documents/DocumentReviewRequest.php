<?php

namespace App\Http\Requests\Api\Documents;

use App\Enums\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(DocumentStatus::class)->except([DocumentStatus::Pending])],
            'reason' => ['required_if:status,rejected,revoked', 'nullable', 'string', 'max:500'],
        ];
    }
}
