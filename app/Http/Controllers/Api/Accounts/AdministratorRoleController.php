<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Enums\RoleCode;
use App\Http\Requests\Api\Accounts\ChangeAdministratorRoleRequest;
use App\Http\Resources\ManagedUserResource;
use App\Models\User;
use App\Services\Accounts\AdministratorRole;

class AdministratorRoleController
{
    public function update(ChangeAdministratorRoleRequest $request, User $user, AdministratorRole $roles): ManagedUserResource
    {
        return new ManagedUserResource($roles->change(
            $request->user(),
            $user,
            $request->boolean('is_admin'),
            $request->enum('fallback_role', RoleCode::class),
        ));
    }
}
