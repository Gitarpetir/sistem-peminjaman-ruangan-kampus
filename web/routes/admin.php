<?php

use App\Http\Controllers\Admin\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/', [MahasiswaController::class, 'index'])->name('index');
    Route::post('/', [MahasiswaController::class, 'store'])->name('store');
    Route::put('/{mahasiswa}', [MahasiswaController::class, 'update'])->whereNumber('mahasiswa')->name('update');
    Route::patch('/{mahasiswa}/status', [MahasiswaController::class, 'status'])->whereNumber('mahasiswa')->name('status');
});
