<?php

use App\Http\Controllers\Api\Properties\PropertyController;
use App\Http\Controllers\Api\Properties\RoomController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('owner')->name('owner.')->middleware(['verified', RequireRole::class.':propietario'])->group(function (): void {
        Route::apiResource('properties', PropertyController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('properties/{property}/rooms', [RoomController::class, 'addRoom'])->whereNumber('property');
    });
});
