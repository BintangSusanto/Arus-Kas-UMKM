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

Route::get('/traffic', function () {
    return view('traffic');
})->name('traffic');