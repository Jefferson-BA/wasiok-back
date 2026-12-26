<?php

namespace App\Services\Accounts;

use App\Enums\RoleCode;
use App\Exceptions\BusinessRule;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdministratorRole
{
    public function change(User $actor, User $target, bool $isAdmin, ?RoleCode $fallback): User
    {
        return DB::transaction(function () use ($actor, $target, $isAdmin, $fallback): User {
            $account = User::query()->lockForUpdate()->findOrFail($target->id);
            $previous = $account->role_code;

            if ($previous === RoleCode::Superadmin) {
                throw new BusinessRule('SUPERADMIN_ROLE_PROTECTED', 'El rol de superadministrador está protegido.', 403);
            }

            if (($previous === RoleCode::Admin) === $isAdmin) {
                return $account->load('permissions');
            }

            $role = $isAdmin ? RoleCode::Admin : ($account->previous_role_code ?? $fallback);

            if ($role === null) {
                throw ValidationException::withMessages([
                    'fallback_role' => 'Selecciona propietario o inquilino para esta cuenta.',
                ]);
            }

            $account->role_code = $role;
            $account->previous_role_code = $isAdmin ? $previous : null;
            $account->save();

            if (! $isAdmin) {
                $account->permissions()->detach();
                match ($role) {
                    RoleCode::Owner => $account->ownerProfile()->firstOrCreate(),
                    RoleCode::Tenant => $account->tenantProfile()->firstOrCreate(),
                    default => throw new \LogicException('Invalid restored role.'),
                };
            }

            AuditLog::record($actor, $account, 'user.role_changed', [
                'previous_role' => $previous->value,
                'new_role' => $role->value,
            ]);

            return $account->load('permissions');
        }, 3);
    }
}
