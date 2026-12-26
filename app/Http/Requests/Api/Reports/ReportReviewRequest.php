<?php

namespace App\Http\Requests\Api\Reports;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReportStatus::class)->except([ReportStatus::Pending])],
            'resolution' => ['required_if:status,resolved,dismissed', 'nullable', 'string', 'max:1000'],
        ];
    }
}
