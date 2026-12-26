<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
class ManagedUserResource extends AdministratorResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [...parent::toArray($request), 'previous_role_code' => $this->previous_role_code?->value];
    }
}
