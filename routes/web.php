<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
]))->name('home');

Route::get('api/user', fn (Request $request) => response()->json($request->user()))
    ->middleware(['auth:sanctum', 'verified'])
    ->name('user.show');

require __DIR__.'/settings.php';
require __DIR__.'/documentation.php';
