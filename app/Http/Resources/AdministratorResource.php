<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class AdministratorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'name', 'email', 'role_code', 'email_verified_at', 'suspended_at']),
            'permissions' => $this->permissions->pluck('code'),
        ];
    }
}
