<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Enums\RoleCode;
use App\Http\Requests\Api\Accounts\AdminPermissionsRequest;
use App\Http\Requests\Api\Accounts\CreateAdministratorRequest;
use App\Http\Requests\Api\Accounts\UserDirectoryRequest;
use App\Http\Resources\AdministratorResource;
use App\Http\Resources\ManagedUserResource;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdministratorController
{
    public function administrators(UserDirectoryRequest $request): AnonymousResourceCollection
    {
        $columns = ['id', 'name', 'email', 'role_code', 'email_verified_at', 'suspended_at'];
        $query = User::query()->with('permissions')->orderBy('id');

        if ($request->validated('scope') !== 'all') {
            return AdministratorResource::collection($query->where('role_code', RoleCode::Admin)->paginate(15, $columns));
        }

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%');
            });
        }

        if ($role = $request->enum('role', RoleCode::class)) {
            $query->where('role_code', $role);
        }

        return ManagedUserResource::collection($query
            ->paginate($request->integer('per_page', 15), [...$columns, 'previous_role_code'])
            ->withQueryString());
    }

    public function createAdministrator(CreateAdministratorRequest $request): JsonResponse
    {
        try {
            $administrator = DB::transaction(function () use ($request): User {
                $account = new User([...$request->safe()->only(['name', 'email']), 'password' => Str::random(48)]);
                $account->role()->associate(RoleCode::Admin->value);
                $account->save();
                $account->permissions()->sync(Permission::query()->whereIn('code', $request->validated('permissions', []))->pluck('id')->all());
                AuditLog::record($request->user(), $account, 'admin.created');

                return $account;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo.']);
        }

        return response()->json(['data' => $administrator->only(['id', 'name', 'email', 'role_code'])], 201);
    }

    public function inviteAdministrator(User $user): JsonResponse
    {
        abort_unless($user->role_code === RoleCode::Admin && ! $user->suspended_at, 404);
        $status = Password::broker(config('fortify.passwords'))->sendResetLink(['email' => $user->email]);

        return response()->json(['message' => __($status)], $status === Password::RESET_LINK_SENT ? 202 : 429);
    }

    public function permissions(AdminPermissionsRequest $request, User $user): Response
    {
        DB::transaction(function () use ($request, $user): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($account->role_code === RoleCode::Admin, 403);
            $account->permissions()->sync(Permission::query()->whereIn('code', $request->validated('permissions'))->pluck('id')->all());
        }, 3);

        return response()->noContent();
    }
}
