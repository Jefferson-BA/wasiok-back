<?php

use App\Http\Controllers\Api\Documents\DocumentController;
use App\Http\Controllers\Api\Documents\DocumentDownloadController;
use App\Http\Controllers\Api\Documents\DocumentReviewController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::get('documents/{scope}/{id}/download', [DocumentDownloadController::class, 'download'])
        ->whereIn('scope', ['identity', 'property'])->whereNumber('id');
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('owner')->name('owner.')->middleware(['verified', RequireRole::class.':propietario'])->group(function (): void {
        Route::get('identity-documents', [DocumentController::class, 'index']);
        Route::post('identity-documents', [DocumentController::class, 'store'])->middleware('throttle:10,1');
        Route::get('properties/{property}/documents', [DocumentController::class, 'index'])->whereNumber('property');
        Route::post('properties/{property}/documents', [DocumentController::class, 'store'])
            ->whereNumber('property')->middleware('throttle:10,1');
    });
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('admin')->middleware('verified')->group(function (): void {
        Route::get('documents/{scope}', [DocumentReviewController::class, 'pending'])
            ->whereIn('scope', ['identity', 'property'])->middleware('can:documents.review');
        Route::patch('documents/{scope}/{id}', [DocumentReviewController::class, 'review'])
            ->whereIn('scope', ['identity', 'property'])->whereNumber('id')->middleware('can:documents.review');
    });
});
