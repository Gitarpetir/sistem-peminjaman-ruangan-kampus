<?php

use App\Http\Controllers\PembaruanController;
use Illuminate\Support\Facades\Route;

Route::get('/pembaruan/{pengguna}', PembaruanController::class)
    ->whereNumber('pengguna')
    ->middleware('signed:relative')
    ->name('pembaruan');
