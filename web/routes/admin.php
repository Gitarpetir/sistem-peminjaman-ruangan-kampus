<?php

use App\Http\Controllers\Admin\DosenController;
use App\Http\Controllers\Admin\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/', [MahasiswaController::class, 'index'])->name('index');
    Route::post('/', [MahasiswaController::class, 'store'])->name('store');
    Route::put('/{mahasiswa}', [MahasiswaController::class, 'update'])->whereNumber('mahasiswa')->name('update');
    Route::patch('/{mahasiswa}/status', [MahasiswaController::class, 'status'])->whereNumber('mahasiswa')->name('status');
});

Route::prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/', [DosenController::class, 'index'])->name('index');
    Route::post('/', [DosenController::class, 'store'])->name('store');
    Route::put('/{dosen}', [DosenController::class, 'update'])->whereNumber('dosen')->name('update');
    Route::patch('/{dosen}/password', [DosenController::class, 'password'])->whereNumber('dosen')->name('password');
    Route::patch('/{dosen}/status', [DosenController::class, 'status'])->whereNumber('dosen')->name('status');
});
