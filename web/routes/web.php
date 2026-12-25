<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

// Autentikasi
require __DIR__.'/auth.php';

// Halaman yang memerlukan login
Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'home']);

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::patch('/profil/kata-sandi', [ProfilController::class, 'kataSandi'])->name('profil.kata-sandi');

    // Admin Program Studi
    Route::prefix('admin')
        ->middleware('role:admin')
        ->name('admin.')
        ->group(__DIR__.'/admin.php');

    // Mahasiswa dan PJ Mata Kuliah
    Route::prefix('mahasiswa')
        ->middleware('role:mahasiswa')
        ->name('mahasiswa.')
        ->group(__DIR__.'/mahasiswa.php');

    // Dosen
    Route::prefix('dosen')
        ->middleware('role:dosen')
        ->name('dosen.')
        ->group(__DIR__.'/dosen.php');

});
