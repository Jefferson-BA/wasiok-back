<?php

namespace App\Http\Requests\Api\Accounts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CreateAdministratorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'permissions' => ['sometimes', 'array', 'max:20'],
            'permissions.*' => ['string', 'distinct', 'exists:permissions,code'],
        ];
    }
}
