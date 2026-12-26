<?php

use Illuminate\Support\Facades\Route;

Route::get('/docs', function () {
    abort_unless(app()->isLocal(), 404);

    return view('api-docs');
})->name('docs.ui');

Route::get('/docs/openapi.json', function () {
    abort_unless(app()->isLocal(), 404);

    return response()->file(base_path('docs/openapi.json'), ['Content-Type' => 'application/json']);
})->name('docs.openapi');
