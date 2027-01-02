<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/beranda', function () {
    return view('beranda');
})->name('beranda');

Route::get('/history', function () {
    return view('history');
})->name('history');

// Halaman Keuangan khusus Admin
Route::middleware('role:admin')->group(function () {

    Route::view('/keuangan', 'keuangan.index')
        ->name('keuangan.index');

    Route::view('/keuangan/kategori', 'keuangan.kategori')
        ->name('keuangan.kategori');

});

// Pratinjau lokal
if (app()->environment('local')) {

    Route::get('/preview/keuangan', function () {

        abort_unless(
            in_array(request()->ip(), ['127.0.0.1', '::1'], true),
            404
        );

        return view('keuangan.index', ['isPreview' => true]);
    });

    Route::get('/preview/keuangan/kategori', function () {

        abort_unless(
            in_array(request()->ip(), ['127.0.0.1', '::1'], true),
            404
        );

        return view('keuangan.kategori', ['isPreview' => true]);
    });

}