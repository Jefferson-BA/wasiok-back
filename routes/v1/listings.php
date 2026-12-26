<?php

use App\Http\Controllers\Api\Listings\ListingModerationController;
use App\Http\Controllers\Api\Listings\ListingPhotoController;
use App\Http\Controllers\Api\Listings\ListingPublicationController;
use App\Http\Controllers\Api\Listings\ListingRetentionController;
use App\Http\Controllers\Api\Listings\OwnerContactController;
use App\Http\Controllers\Api\Listings\OwnerListingController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('owner')->name('owner.')->middleware(['verified', RequireRole::class.':propietario'])->group(function (): void {
        Route::patch('contact-settings', [OwnerContactController::class, 'updateContact']);

        Route::get('listings', [OwnerListingController::class, 'index'])->name('listings.index');
        Route::post('listings', [OwnerListingController::class, 'store'])->name('listings.store');
        Route::patch('listings/{listing}', [OwnerListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
        Route::post('listings/{listing}/publish', [ListingPublicationController::class, 'publish'])->whereNumber('listing')->name('listings.publish');
        Route::post('listings/{listing}/renew', [ListingPublicationController::class, 'renew'])->whereNumber('listing')->name('listings.renew');
        Route::post('listings/{listing}/pause', [ListingPublicationController::class, 'pause'])->whereNumber('listing')->name('listings.pause');
        Route::post('listings/{listing}/rent', [ListingPublicationController::class, 'rent'])->whereNumber('listing')->name('listings.rent');
        Route::get('listings/{listing}/photos/{photo}', [ListingPhotoController::class, 'ownerPhoto'])
            ->whereNumber(['listing', 'photo'])->name('photos.show');
        Route::post('listings/{listing}/photos', [ListingPhotoController::class, 'store'])
            ->whereNumber('listing')->middleware('throttle:20,1')->name('photos.store');
        Route::delete('listings/{listing}/photos/{photo}', [ListingPhotoController::class, 'destroy'])->whereNumber(['listing', 'photo']);
        Route::put('listings/retention', [ListingRetentionController::class, 'retention']);
    });
});

Route::middleware(['auth:sanctum', RequireRole::class])->group(function (): void {
    Route::prefix('admin')->middleware('verified')->group(function (): void {
        Route::post('listings/{listing}/moderate', [ListingModerationController::class, 'pause'])
            ->whereNumber('listing')->middleware('can:listings.moderate');
        Route::delete('listings/{listing}/moderate', [ListingModerationController::class, 'clearModeration'])
            ->whereNumber('listing')->middleware('can:listings.moderate');
    });
});
