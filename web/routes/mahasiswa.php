<?php

use App\Http\Controllers\Mahasiswa\PjController;
use Illuminate\Support\Facades\Route;

Route::view('jadwal', 'mahasiswa.jadwal.index')->name('jadwal.index');

Route::post('kelas/{kelas}/pengajuan-pj', [PjController::class, 'ajukan'])
    ->whereNumber('kelas')->name('pj.ajukan');
Route::post('pengajuan-pj/{pengajuan}/batalkan', [PjController::class, 'batalkan'])
    ->whereNumber('pengajuan')->name('pj.batalkan');
Route::post('penugasan-pj/{penugasan}/mundur', [PjController::class, 'mundur'])
    ->whereNumber('penugasan')->name('pj.mundur');
