<?php

use App\Http\Controllers\Api\Accounts\AccountSuspensionController;
use App\Http\Controllers\Api\Accounts\AdministratorController;
use App\Http\Controllers\Api\Accounts\AdministratorRoleController;
use App\Http\Controllers\Api\Accounts\UniversityDomainController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('admin')->middleware('verified')->group(function (): void {
        Route::post('users/{user}/suspend', [AccountSuspensionController::class, 'suspend'])
            ->whereNumber('user')->middleware('can:accounts.suspend');
        Route::get('users', [AdministratorController::class, 'administrators'])->middleware(RequireRole::class.':superadmin');
        Route::post('users', [AdministratorController::class, 'createAdministrator'])->middleware(RequireRole::class.':superadmin');
        Route::patch('users/{user}/role', [AdministratorRoleController::class, 'update'])
            ->whereNumber('user')->middleware(RequireRole::class.':superadmin');
        Route::post('users/{user}/invite', [AdministratorController::class, 'inviteAdministrator'])
            ->whereNumber('user')->middleware([RequireRole::class.':superadmin', 'throttle:6,1']);
        Route::put('users/{user}/permissions', [AdministratorController::class, 'permissions'])
            ->whereNumber('user')->middleware(RequireRole::class.':superadmin');

        Route::get('university-domains', [UniversityDomainController::class, 'universityDomains'])->middleware(RequireRole::class.':superadmin');
        Route::put('university-domains/{domain}', [UniversityDomainController::class, 'saveUniversityDomain'])->middleware(RequireRole::class.':superadmin');
    });
});
