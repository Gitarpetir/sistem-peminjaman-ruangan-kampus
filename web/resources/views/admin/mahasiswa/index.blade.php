@extends('layouts.app')

@section('title', 'Akun & Aktivasi')
@section('header', 'Akun & Aktivasi')
@section('subheader', 'Kelola akun mahasiswa dan penerbitan tautan aktivasi')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex gap-5 text-sm font-semibold" aria-label="Jenis akun">
                <span aria-current="page" class="border-b-2 border-[#275dad] py-2 text-[#275dad]">Mahasiswa</span>
                <span aria-disabled="true" class="py-2 text-slate-400">Dosen</span>
            </nav>
            <a href="{{ route('admin.mahasiswa.create') }}" class="btn-primary">+ Tambah mahasiswa</a>
        </div>

        @if ($errors->any())
            <x-alert type="error" title="Periksa kembali data" :dismissible="false">
                <ul class="max-h-48 list-inside list-disc overflow-y-auto">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card min-w-0 space-y-3 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-[#14274e]">Impor mahasiswa</h2>
                    <a class="text-sm font-semibold text-[#275dad] hover:underline" href="{{ route('admin.mahasiswa.template') }}">Unduh template Excel</a>
                </div>
                <p class="text-sm text-slate-600">Gunakan satu lembar XLSX, maksimal 2 MiB dan 1.000 mahasiswa. Pertahankan NIM sebagai teks. Jika satu baris gagal, seluruh impor dibatalkan.</p>
                <form method="POST" action="{{ route('admin.mahasiswa.impor') }}" enctype="multipart/form-data"
                      class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    @csrf
                    <label for="file" class="sr-only">Berkas Excel mahasiswa</label>
                    <input class="form-input min-w-0 flex-1 file:mr-3 file:font-semibold file:text-[#275dad]" type="file" id="file" name="file" accept=".xlsx" required>
                    <button type="submit" class="btn-secondary">Impor XLSX</button>
                </form>
            </section>
            <section class="card space-y-3 p-5">
                <h2 class="font-bold text-[#14274e]">Tautan aktivasi</h2>
                <p class="text-sm text-slate-600">Khusus akun aktif yang belum membuat kata sandi. Tautan berlaku 24 jam dan hanya dapat digunakan sekali. Penerbitan ulang mencabut tautan sebelumnya.</p>
                <button type="button" class="btn-secondary" data-modal-open="ekspor-angkatan" @disabled(!$angkatan)>Terbitkan & unduh per angkatan</button>
            </section>
        </div>

        <section class="card min-w-0">
            <div class="border-b border-slate-100 p-5">
                <h2 class="font-bold text-[#14274e]">Daftar mahasiswa ({{ $mahasiswa->total() }})</h2>
                <form method="GET" action="{{ route('admin.mahasiswa.index') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1.5fr_auto]">
                    <div>
                        <label class="form-label" for="q">Nama atau NIM</label>
                        <input class="form-input" type="search" name="q" id="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari mahasiswa">
                    </div>
                    <div>
                        <label class="form-label" for="angkatan">Angkatan</label>
                        <select class="form-input" name="angkatan" id="angkatan">
                            <option value="">Semua</option>
                            @foreach ($angkatan as $tahun)
                                <option value="{{ $tahun }}" @selected((string) ($filter['angkatan'] ?? '') === (string) $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="status">Status akun</label>
                        <select class="form-input" name="status" id="status">
                            <option value="">Semua status</option>
                            @foreach (['semua_aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'aktif' => 'Aktif · sudah aktivasi', 'belum_aktivasi' => 'Aktif · belum aktivasi'] as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(($filter['status'] ?? '') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary">Terapkan</button>
                        <a class="btn-secondary" href="{{ route('admin.mahasiswa.index') }}">Reset</a>
                    </div>
                </form>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($mahasiswa as $akun)
                    <li class="grid min-w-0 items-center gap-3 p-5 text-sm sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1.5fr]">
                        <div class="min-w-0 wrap-anywhere">
                            <p class="font-semibold text-[#14274e]">{{ $akun['nama'] }}</p>
                            <p class="text-slate-600">NIM {{ $akun['nim'] }} · Angkatan {{ $akun['angkatan'] ?? '—' }}</p>
                            <p class="text-slate-500">{{ $akun['email'] ?? '—' }}</p>
                        </div>
                        <div>
                            <x-status-badge :status="$akun['is_active'] ? 'aktif' : 'nonaktif'" />
                            <p class="mt-1 text-xs text-slate-600">{{ $akun['sudah_aktivasi'] ? 'Sudah aktivasi' : 'Belum aktivasi' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold text-[#275dad] sm:col-span-2 xl:col-span-1 xl:justify-end">
                            <a href="{{ route('admin.mahasiswa.edit', $akun['id']) }}" class="hover:underline">Edit</a>
                            <button type="button" class="{{ $akun['is_active'] ? 'text-rose-700' : 'text-emerald-700' }}" data-modal-open="status-{{ $akun['id'] }}">
                                {{ $akun['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            @if ($akun['status'] === 'belum_aktivasi')
                                <button type="button" class="hover:underline" data-modal-open="aktivasi-{{ $akun['id'] }}">Terbitkan & unduh tautan</button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="p-8 text-center text-sm text-slate-500">
                        {{ $mahasiswa->total() || filled($filter['q'] ?? null) || filled($filter['angkatan'] ?? null) || filled($filter['status'] ?? null)
                            ? 'Tidak ada mahasiswa yang sesuai. Coba atur ulang filter.' : 'Belum ada akun mahasiswa.' }}
                    </li>
                @endforelse
            </ul>
            @if ($mahasiswa->hasPages())
                <div class="border-t border-slate-100 p-5">{{ $mahasiswa->links() }}</div>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    @include('admin.mahasiswa.konfirmasi')
@endpush
