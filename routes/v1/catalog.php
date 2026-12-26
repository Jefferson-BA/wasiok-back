<?php

use App\Http\Controllers\Api\Billing\PlanController;
use App\Http\Controllers\Api\Listings\CatalogController;
use App\Http\Controllers\Api\Listings\ListingPhotoController;
use Illuminate\Support\Facades\Route;

Route::get('listings', [CatalogController::class, 'index']);
Route::get('listings/{listing}', [CatalogController::class, 'show'])->whereNumber('listing');
Route::get('listings/{listing}/photos/{photo}', [ListingPhotoController::class, 'publicPhoto'])
    ->whereNumber(['listing', 'photo'])->name('photos.show');
Route::get('services', [CatalogController::class, 'services']);
Route::get('plans', [PlanController::class, 'plans']);
