<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function update(User $user, Property $property): bool
    {
        return $user->role_code === RoleCode::Owner
            && $property->ownerProfile->user_id === $user->id;
    }
}
