<?php

use App\Http\Controllers\KalenderController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\Mahasiswa\KetersediaanController;
use App\Http\Controllers\Mahasiswa\KontakAdminController;
use App\Http\Controllers\Mahasiswa\NotifikasiController;
use App\Http\Controllers\Mahasiswa\PeminjamanController;
use App\Http\Controllers\Mahasiswa\PerpindahanController;
use App\Http\Controllers\Mahasiswa\PerubahanPermanenController;
use App\Http\Controllers\Mahasiswa\PjController;
use App\Http\Controllers\Mahasiswa\RuanganController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('jadwal', [KalenderController::class, 'mahasiswa'])->name('jadwal.index');
Route::get('ketersediaan', [KetersediaanController::class, 'index'])->name('ketersediaan.index');
Route::get('ketersediaan/denah', [KetersediaanController::class, 'denah'])->name('ketersediaan.denah');
Route::get('ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
Route::get('ruangan/{ruangan}', [RuanganController::class, 'show'])->whereNumber('ruangan')->name('ruangan.show');
Route::get('kontak-admin', [KontakAdminController::class, 'index'])->name('kontak-admin.index');
Route::post('kontak-admin', [KontakAdminController::class, 'store'])->name('kontak-admin.store');

Route::get('riwayat', RiwayatController::class)->name('riwayat.index');
Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
Route::patch('notifikasi/dibaca', [NotifikasiController::class, 'dibaca'])->name('notifikasi.dibaca');

Route::prefix('peminjaman')->name('peminjaman.')->group(function () {
    Route::get('/', [PeminjamanController::class, 'index'])->name('index');
    Route::get('/ajukan', [PeminjamanController::class, 'create'])->name('create');
    Route::get('/pratinjau', [PeminjamanController::class, 'pratinjau'])->name('pratinjau');
    Route::post('/', [PeminjamanController::class, 'store'])->name('store');
    Route::patch('/{peminjaman}/batalkan', [PeminjamanController::class, 'batalkan'])->whereNumber('peminjaman')->name('batalkan');
});

Route::prefix('pertemuan/{pertemuan}')->whereNumber('pertemuan')->name('pj.pertemuan.')->group(function () {
    Route::get('/pindah', [PerpindahanController::class, 'create'])->name('pindah');
    Route::get('/pratinjau', [PerpindahanController::class, 'pratinjau'])->name('pratinjau');
    Route::patch('/pindah', [PerpindahanController::class, 'store'])->name('simpan');
    Route::patch('/kembalikan', [PerpindahanController::class, 'kembalikan'])->name('kembalikan');
    Route::get('/seterusnya', [PerubahanPermanenController::class, 'create'])->name('permanen');
    Route::get('/seterusnya/pratinjau', [PerubahanPermanenController::class, 'pratinjau'])->name('permanen.pratinjau');
    Route::post('/seterusnya', [PerubahanPermanenController::class, 'store'])->name('permanen.simpan');
});
Route::patch('usulan-jadwal/{pengajuan}/batalkan', [PerubahanPermanenController::class, 'batalkan'])
    ->whereNumber('pengajuan')->name('pj.permanen.batalkan');
Route::get('mata-kuliah', [PjController::class, 'kelas'])->name('pj.kelas');
Route::get('pengajuan-pj', [PjController::class, 'pengajuan'])->name('pj.pengajuan');
Route::post('kelas/{kelas}/pengajuan-pj', [PjController::class, 'ajukan'])
    ->whereNumber('kelas')->name('pj.ajukan');
Route::post('pengajuan-pj/{pengajuan}/batalkan', [PjController::class, 'batalkan'])
    ->whereNumber('pengajuan')->name('pj.batalkan');
Route::post('penugasan-pj/{penugasan}/mundur', [PjController::class, 'mundur'])
    ->whereNumber('penugasan')->name('pj.mundur');
