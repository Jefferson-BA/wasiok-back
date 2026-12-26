<?php

use App\Http\Controllers\Api\Billing\BenefitController;
use App\Http\Controllers\Api\Billing\FeaturedListingController;
use App\Http\Controllers\Api\Billing\PlanController;
use App\Http\Controllers\Api\Billing\PurchaseController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('owner')->name('owner.')->middleware(['verified', RequireRole::class.':propietario'])->group(function (): void {
        Route::post('checkout', [PurchaseController::class, 'checkout']);
        Route::get('purchases', [PurchaseController::class, 'purchases']);
        Route::get('purchases/{purchase:reference}', [PurchaseController::class, 'purchase'])->whereUuid('purchase');
        Route::post('purchases/{purchase:reference}/confirm-test', [PurchaseController::class, 'confirm'])->whereUuid('purchase');
        Route::get('benefits', [BenefitController::class, 'benefits']);
        Route::put('featured', [FeaturedListingController::class, 'feature']);
    });
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('admin')->middleware('verified')->group(function (): void {
        Route::patch('plans/{plan:code}', [PlanController::class, 'updatePlan'])->middleware(RequireRole::class.':superadmin');
    });
});
