<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CashAccountController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\RecapController;

Route::middleware(['web', 'role:admin'])->group(function () {

    // Master Kategori
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show'])
        ->whereNumber('id');
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::patch('/categories/{id}', [CategoryController::class, 'update'])
        ->whereNumber('id');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])
        ->whereNumber('id');

    // Master Akun Kas
    Route::get('/cash-accounts', [CashAccountController::class, 'index']);
    Route::get('/cash-accounts/{id}', [CashAccountController::class, 'show'])
        ->whereNumber('id');
    Route::post('/cash-accounts', [CashAccountController::class, 'store']);
    Route::patch('/cash-accounts/{id}', [CashAccountController::class, 'update'])
        ->whereNumber('id');
    Route::delete('/cash-accounts/{id}', [CashAccountController::class, 'destroy'])
        ->whereNumber('id');

    // Transaksi
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show'])
        ->whereNumber('id');
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::patch('/transactions/{id}', [TransactionController::class, 'update'])
        ->whereNumber('id');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])
        ->whereNumber('id');
});

// Rekap untuk Admin dan Owner
Route::middleware(['web', 'role:admin,owner'])->group(function () {
    Route::get('/rekap', [RecapController::class, 'index']);
    Route::get('/rekap/kategori', [RecapController::class, 'categories']);
    Route::get('/rekap/tren', [RecapController::class, 'trends']);
});