@extends('layouts.app')

@section('title', $mahasiswa ? 'Ubah akun' : 'Tambah mahasiswa')

@section('atas')
    <x-kampus.kembali :href="route('admin.mahasiswa.index')">Semua mahasiswa</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $mahasiswa ? 'Ubah akun' : 'Tambah mahasiswa' }}</h1>
        <p class="mt-3.25 text-lavender">{{ $mahasiswa ? $mahasiswa['nama'] : 'Mahasiswa membuat kata sandinya sendiri lewat tautan aktivasi.' }}</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah>
        <form class="grid gap-5.25" method="POST" action="{{ $mahasiswa ? route('admin.mahasiswa.update', $mahasiswa['id']) : route('admin.mahasiswa.store') }}">
            @csrf
            @if ($mahasiswa)
                @method('PUT')
            @endif

            <x-kampus.isian-teks nama="nama" label="Nama lengkap" :nilai="$mahasiswa['nama'] ?? null" maxlength="150" required />
            <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] gap-3.25 max-xs:grid-cols-1">
                <x-kampus.isian-teks nama="nim" label="NIM" :nilai="$mahasiswa['nim'] ?? null" inputmode="numeric" maxlength="30" required />
                <x-kampus.isian-teks nama="angkatan" label="Angkatan" :nilai="$mahasiswa['angkatan'] ?? null" inputmode="numeric" maxlength="4" required />
            </div>
            <x-kampus.isian-teks nama="email" label="Email" :nilai="$mahasiswa['email'] ?? null" type="email" maxlength="150" required />
            <x-kampus.uraian nama="profil" label="Profil (boleh kosong)">{{ old('profil', $mahasiswa['profil'] ?? '') }}</x-kampus.uraian>

            <div class="flex flex-wrap gap-2 max-md:grid">
                <x-kampus.tombol>{{ $mahasiswa ? 'Simpan perubahan' : 'Simpan akun' }}</x-kampus.tombol>
                @if ($mahasiswa['is_active'] ?? false)
                    <x-kampus.tombol type="button" jenis="polos" data-buka="nonaktifkan-akun">Nonaktifkan akun</x-kampus.tombol>
                @endif
            </div>
        </form>
        <x-slot:samping>
            <x-pengguna.kartu class="max-md:hidden" peran="mahasiswa" label="NIM" kolom="nim" :nama="old('nama', $mahasiswa['nama'] ?? null)" :nomor="old('nim', $mahasiswa['nim'] ?? null)">
                @unless ($mahasiswa)
                    <x-kampus.langkah class="border-t border-white/20 pt-5.25" judul="Setelah disimpan" :daftar="[
                        'Salin tautan aktivasinya.',
                        'Kirim tautan itu ke mahasiswanya.',
                        'Mahasiswa membuat kata sandinya sendiri.',
                    ]" />
                @endunless
            </x-pengguna.kartu>
        </x-slot:samping>
    </x-kampus.belah>
@endsection

@if ($mahasiswa['is_active'] ?? false)
    @push('modals')
        <x-pengguna.nonaktifkan :nama="$mahasiswa['nama']" :alamat="route('admin.mahasiswa.status', $mahasiswa['id'])" />
    @endpush
@endif
