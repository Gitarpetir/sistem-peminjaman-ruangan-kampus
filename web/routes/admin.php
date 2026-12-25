<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DosenController;
use App\Http\Controllers\Admin\ExcelJadwalController;
use App\Http\Controllers\Admin\ExcelMahasiswaController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KontakAdminController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\PerubahanPermanenController;
use App\Http\Controllers\Admin\PjController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KetersediaanController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('kontak-admin', [KontakAdminController::class, 'index'])->name('kontak-admin.index');
Route::patch('kontak-admin/{pesan}/balas', [KontakAdminController::class, 'balas'])->whereNumber('pesan')->name('kontak-admin.balas');

Route::get('riwayat', RiwayatController::class)->name('riwayat.index');
Route::get('ketersediaan', [KetersediaanController::class, 'index'])->name('ketersediaan.index');

Route::prefix('peminjaman')->name('peminjaman.')->group(function () {
    Route::get('/', [PeminjamanController::class, 'index'])->name('index');
    Route::patch('/{peminjaman}/setujui', [PeminjamanController::class, 'setujui'])->whereNumber('peminjaman')->name('setujui');
    Route::patch('/{peminjaman}/tolak', [PeminjamanController::class, 'tolak'])->whereNumber('peminjaman')->name('tolak');
    Route::patch('/{peminjaman}/batalkan', [PeminjamanController::class, 'batalkan'])->whereNumber('peminjaman')->name('batalkan');
    Route::patch('/{peminjaman}/surat', [PeminjamanController::class, 'surat'])->whereNumber('peminjaman')->name('surat');
});

Route::prefix('perubahan-jadwal')->name('permanen.')->group(function () {
    Route::get('/', [PerubahanPermanenController::class, 'index'])->name('index');
    Route::patch('/{pengajuan}/setujui', [PerubahanPermanenController::class, 'setujui'])->whereNumber('pengajuan')->name('setujui');
    Route::patch('/{pengajuan}/tolak', [PerubahanPermanenController::class, 'tolak'])->whereNumber('pengajuan')->name('tolak');
});

Route::prefix('pj')->name('pj.')->group(function () {
    Route::get('/pengajuan', [PjController::class, 'pengajuan'])->name('pengajuan');
    Route::patch('/pengajuan/{pengajuan}/setujui', [PjController::class, 'setujui'])->whereNumber('pengajuan')->name('setujui');
    Route::patch('/pengajuan/{pengajuan}/tolak', [PjController::class, 'tolak'])->whereNumber('pengajuan')->name('tolak');
    Route::get('/aktif', [PjController::class, 'aktif'])->name('aktif');
    Route::patch('/penugasan/{penugasan}/cabut', [PjController::class, 'cabut'])->whereNumber('penugasan')->name('cabut');
    Route::get('/riwayat', [PjController::class, 'riwayat'])->name('riwayat');
});

Route::prefix('semester')->name('semester.')->group(function () {
    Route::get('/', [SemesterController::class, 'index'])->name('index');
    Route::get('/tambah', [SemesterController::class, 'create'])->name('create');
    Route::post('/', [SemesterController::class, 'store'])->name('store');
    Route::get('/{semester}/edit', [SemesterController::class, 'edit'])->whereNumber('semester')->name('edit');
    Route::put('/{semester}', [SemesterController::class, 'update'])->whereNumber('semester')->name('update');
    Route::patch('/{semester}/aktifkan', [SemesterController::class, 'aktifkan'])->whereNumber('semester')->name('aktifkan');
});

Route::prefix('kelas')->name('kelas.')->group(function () {
    Route::get('/', [KelasController::class, 'index'])->name('index');
    Route::get('/tambah', [KelasController::class, 'create'])->name('create');
    Route::post('/', [KelasController::class, 'store'])->name('store');
    Route::get('/{kelas}/edit', [KelasController::class, 'edit'])->whereNumber('kelas')->name('edit');
    Route::put('/{kelas}', [KelasController::class, 'update'])->whereNumber('kelas')->name('update');
    Route::delete('/{kelas}', [KelasController::class, 'destroy'])->whereNumber('kelas')->name('destroy');
});

Route::prefix('ruangan')->name('ruangan.')->group(function () {
    Route::get('/', [RuanganController::class, 'index'])->name('index');
    Route::get('/tambah', [RuanganController::class, 'create'])->name('create');
    Route::post('/', [RuanganController::class, 'store'])->name('store');
    Route::get('/{ruangan}/edit', [RuanganController::class, 'edit'])->whereNumber('ruangan')->name('edit');
    Route::put('/{ruangan}', [RuanganController::class, 'update'])->whereNumber('ruangan')->name('update');
    Route::get('/{ruangan}/konfirmasi-nonaktif', [RuanganController::class, 'konfirmasiNonaktif'])->whereNumber('ruangan')->name('konfirmasi-nonaktif');
    Route::patch('/{ruangan}/status', [RuanganController::class, 'status'])->whereNumber('ruangan')->name('status');
});

Route::prefix('jadwal')->name('jadwal.')->group(function () {
    Route::get('/', [JadwalController::class, 'index'])->name('index');
    Route::get('/kalender', [KalenderController::class, 'admin'])->name('kalender');
    Route::get('/tambah', [JadwalController::class, 'create'])->name('create');
    Route::get('/pratinjau', [JadwalController::class, 'pratinjau'])->name('pratinjau');
    Route::get('/impor', [ExcelJadwalController::class, 'create'])->name('impor');
    Route::post('/impor', [ExcelJadwalController::class, 'store'])->name('impor.store');
    Route::get('/template', [ExcelJadwalController::class, 'template'])->name('template');
    Route::post('/', [JadwalController::class, 'store'])->name('store');
    Route::get('/{jadwal}/edit', [JadwalController::class, 'edit'])->whereNumber('jadwal')->name('edit');
    Route::put('/{jadwal}', [JadwalController::class, 'update'])->whereNumber('jadwal')->name('update');
    Route::delete('/{jadwal}', [JadwalController::class, 'destroy'])->whereNumber('jadwal')->name('destroy');
});

Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/tambah', [MahasiswaController::class, 'create'])->name('create');
    Route::get('/{mahasiswa}/edit', [MahasiswaController::class, 'edit'])->whereNumber('mahasiswa')->name('edit');
    Route::get('/template', [ExcelMahasiswaController::class, 'template'])->name('template');
    Route::get('/impor', [ExcelMahasiswaController::class, 'create'])->name('impor');
    Route::post('/impor', [ExcelMahasiswaController::class, 'impor'])->name('impor.store');
    Route::post('/aktivasi/angkatan', [ExcelMahasiswaController::class, 'angkatan'])->name('aktivasi.angkatan');
    Route::post('/{mahasiswa}/aktivasi', [ExcelMahasiswaController::class, 'individual'])
        ->whereNumber('mahasiswa')->name('aktivasi.individual');
    Route::get('/', [MahasiswaController::class, 'index'])->name('index');
    Route::post('/', [MahasiswaController::class, 'store'])->name('store');
    Route::put('/{mahasiswa}', [MahasiswaController::class, 'update'])->whereNumber('mahasiswa')->name('update');
    Route::patch('/{mahasiswa}/status', [MahasiswaController::class, 'status'])->whereNumber('mahasiswa')->name('status');
});

Route::prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/tambah', [DosenController::class, 'create'])->name('create');
    Route::get('/{dosen}/edit', [DosenController::class, 'edit'])->whereNumber('dosen')->name('edit');
    Route::get('/{dosen}/password', [DosenController::class, 'editPassword'])->whereNumber('dosen')->name('password.edit');
    Route::get('/', [DosenController::class, 'index'])->name('index');
    Route::post('/', [DosenController::class, 'store'])->name('store');
    Route::put('/{dosen}', [DosenController::class, 'update'])->whereNumber('dosen')->name('update');
    Route::patch('/{dosen}/password', [DosenController::class, 'password'])->whereNumber('dosen')->name('password');
    Route::patch('/{dosen}/status', [DosenController::class, 'status'])->whereNumber('dosen')->name('status');
});
