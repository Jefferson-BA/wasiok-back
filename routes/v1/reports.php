<?php

use App\Http\Controllers\Api\Reports\ReportController;
use App\Http\Controllers\Api\Reports\ReportModerationController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::get('reports', [ReportController::class, 'index']);
    Route::post('listings/{listing}/reports', [ReportController::class, 'store'])
        ->whereNumber('listing')->middleware('throttle:10,1');
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('admin')->middleware('verified')->group(function (): void {
        Route::get('reports', [ReportModerationController::class, 'inbox'])->middleware('can:reports.handle');
        Route::patch('reports/{report}', [ReportModerationController::class, 'review'])->whereNumber('report')->middleware('can:reports.handle');
    });
});
