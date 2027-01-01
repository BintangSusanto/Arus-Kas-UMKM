<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;

Route::middleware(['web', 'role:admin'])->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/categories/{id}', [CategoryController::class, 'show'])
        ->whereNumber('id');

    Route::post('/categories', [CategoryController::class, 'store']);

    Route::patch('/categories/{id}', [CategoryController::class, 'update'])
        ->whereNumber('id');

    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])
        ->whereNumber('id');
});