<?php

namespace App\Http\Requests\Api\Accounts;

use App\Enums\RoleCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeAdministratorRoleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_admin' => ['required', 'boolean'],
            'fallback_role' => [
                'sometimes',
                'required',
                'prohibited_if:is_admin,true,1',
                Rule::enum(RoleCode::class)->only([RoleCode::Owner, RoleCode::Tenant]),
            ],
        ];
    }
}
