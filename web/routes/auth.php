<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordSetupController;
use Illuminate\Support\Facades\Route;

// Formulir auth.login mengirim username dan password dengan CSRF. Peran berasal dari akun.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/atur-kata-sandi/{token}', [PasswordSetupController::class, 'create'])
        ->where('token', '[a-f0-9]{64}')->name('password.setup');
    Route::post('/atur-kata-sandi', [PasswordSetupController::class, 'store'])
        ->name('password.setup.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
