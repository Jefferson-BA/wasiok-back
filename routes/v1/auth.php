<?php

use App\Http\Controllers\Api\Accounts\AccountController;
use App\Http\Controllers\Api\Accounts\PasswordRecoveryController;
use App\Http\Controllers\Api\Accounts\UniversityVerificationController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::middleware('web')->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)->group(function (): void {
    Route::prefix('auth')->middleware('guest:web')->group(function (): void {
        Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');
        Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
        Route::post('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware('throttle:two-factor');
        Route::post('forgot-password', [PasswordRecoveryController::class, 'sendPasswordReset'])->middleware('throttle:6,1');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1');
    });

    Route::post('auth/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');
    Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
        Route::post('auth/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:6,1');
        Route::get('auth/university-email/verify/{reference}', [UniversityVerificationController::class, 'confirmUniversity'])
            ->whereUuid('reference')->middleware(['signed', RequireRole::class.':inquilino'])->name('university.verify');
    });
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::get('auth/me', [AccountController::class, 'show']);
    Route::post('auth/university-email', [UniversityVerificationController::class, 'university'])->middleware([RequireRole::class.':inquilino', 'throttle:6,1']);
});
