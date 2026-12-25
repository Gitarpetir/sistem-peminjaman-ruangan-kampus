<?php

use App\Http\Controllers\KalenderController;
use Illuminate\Support\Facades\Route;

Route::get('jadwal', [KalenderController::class, 'dosen'])->name('jadwal.index');
