<?php

use App\Http\Controllers\Api\Listings\FavoriteController;
use App\Http\Controllers\Api\Listings\ListingContactController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::middleware([RequireRole::class.':inquilino'])->group(function (): void {
        Route::get('favorites', [FavoriteController::class, 'index']);
        Route::put('favorites/{listing}', [FavoriteController::class, 'store'])->whereNumber('listing');
        Route::delete('favorites/{listing}', [FavoriteController::class, 'destroy'])->whereNumber('listing');
        Route::post('listings/{listing}/contact', [ListingContactController::class, 'contact'])
            ->whereNumber('listing')->middleware('throttle:30,1');
    });
});
