<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        /** @var array{name: string, email: string, password: string, role: string} $data */
        $data = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::enum(RoleCode::class)->only([RoleCode::Owner, RoleCode::Tenant])],
        ])->validate();

        $role = RoleCode::from($data['role']);

        return DB::transaction(function () use ($data, $role): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role()->associate($role->value);
            $user->save();

            if ($role === RoleCode::Owner) {
                $user->ownerProfile()->create();
            } else {
                $user->tenantProfile()->create();
            }

            return $user;
        });
    }
}
