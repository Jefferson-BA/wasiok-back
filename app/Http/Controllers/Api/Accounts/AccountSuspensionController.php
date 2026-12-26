<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Enums\RoleCode;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AccountSuspensionController
{
    public function suspend(Request $request, User $user): Response
    {
        abort_if($user->role_code === RoleCode::Superadmin
            || ($user->role_code === RoleCode::Admin && $request->user()->role_code !== RoleCode::Superadmin), 403);

        DB::transaction(function () use ($user, $request): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($target->suspended_at) {
                return;
            }

            $target->forceFill(['suspended_at' => now()])->save();
            DB::table('sessions')->where('user_id', $target->id)->delete();
            AuditLog::record($request->user(), $target, 'account.suspended');
        }, 3);

        return response()->noContent();
    }
}
