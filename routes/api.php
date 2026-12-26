<?php

use App\Http\Middleware\JsonApi;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(JsonApi::class)->group(function (): void {
    require __DIR__.'/v1/auth.php';
    require __DIR__.'/v1/catalog.php';
    require __DIR__.'/v1/tenant.php';
    require __DIR__.'/v1/notifications.php';
    require __DIR__.'/v1/reports.php';
    require __DIR__.'/v1/documents.php';
    require __DIR__.'/v1/properties.php';
    require __DIR__.'/v1/listings.php';
    require __DIR__.'/v1/billing.php';
    require __DIR__.'/v1/administration.php';
});
