<?php

namespace App\Http\Controllers\Api\Accounts;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $tenant = $user->tenantProfile;

        return response()->json(['data' => [
            ...$user->only(['id', 'name', 'email', 'role_code', 'email_verified_at']),
            'permissions' => $user->permissions()->pluck('code'),
            'tenant' => $tenant?->only(['subtype', 'university_confirmation_status', 'university_confirmed_at']),
        ]]);
    }
}
