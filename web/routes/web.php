<?php

use Illuminate\Support\Facades\Route;

// Halaman utama sementara
Route::get('/', function () {
    return view('welcome');
});

// Autentikasi
require __DIR__.'/auth.php';

// Halaman yang memerlukan login
Route::middleware('auth')->group(function () {

    // Admin Program Studi
    Route::prefix('admin')
        ->name('admin.')
        ->group(__DIR__.'/admin.php');

    // Mahasiswa dan PJ Mata Kuliah
    Route::prefix('mahasiswa')
        ->name('mahasiswa.')
        ->group(__DIR__.'/mahasiswa.php');

    // Dosen
    Route::prefix('dosen')
        ->name('dosen.')
        ->group(__DIR__.'/dosen.php');

});