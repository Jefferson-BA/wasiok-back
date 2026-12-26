<?php

namespace App\Http\Requests\Api\Accounts;

use Illuminate\Foundation\Http\FormRequest;

class AdminPermissionsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array', 'max:20'],
            'permissions.*' => ['string', 'distinct', 'exists:permissions,code'],
        ];
    }
}
