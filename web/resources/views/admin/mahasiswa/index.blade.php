@extends('layouts.app')

@section('title', 'Pengguna')
@section('header', 'Pengguna')
@section('subheader', 'Akun mahasiswa dan dosen Teknologi Informasi.')

@section('header-actions')
    <x-kampus.tombol jenis="terang" :href="route('admin.mahasiswa.impor')">Impor dari Excel</x-kampus.tombol>
    <x-kampus.tombol jenis="kuning" :href="route('admin.mahasiswa.create')">Tambah mahasiswa</x-kampus.tombol>
@endsection

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <div class="mb-5.25 flex flex-wrap items-center justify-between gap-x-5.25 gap-y-2">
        <x-pengguna.tab tab="mahasiswa" />
        <x-kampus.taut role="button" href="#tautan-angkatan" data-buka="tautan-angkatan">Tautan per angkatan</x-kampus.taut>
    </div>

    <x-saringan :alamat="route('admin.mahasiswa.index')" :filter="$filter" petunjuk="Cari nama atau NIM" :pemilih="[
        ['label' => 'Angkatan', 'kolom' => 'angkatan', 'pilihan' => ['' => 'Semua angkatan'] + array_combine($angkatan, $angkatan)],
        ['label' => 'Status', 'kolom' => 'status', 'pilihan' => ['' => 'Semua status', 'aktif' => 'Aktif', 'belum_aktivasi' => 'Belum aktivasi', 'nonaktif' => 'Nonaktif']],
    ]" />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <p class="sr-only" role="status">{{ $mahasiswa->total() }} mahasiswa</p>
            @forelse ($mahasiswa as $akun)
                <x-kampus.baris
                    :judul="$akun['nama']"
                    :keterangan="$akun['nim'].($akun['angkatan'] ? ', angkatan '.$akun['angkatan'] : '').($akun['kelas_pj'] ? ', PJ '.count($akun['kelas_pj']).' kelas' : '')"
                    :data-buka="'akun-'.$akun['id']"
                    aria-haspopup="dialog"
                >
                    <x-slot:kotak>
                        <x-kampus.kotak-inisial :nama="$akun['nama']" />
                    </x-slot:kotak>
                    <x-kampus.status class="max-md:col-start-2" :nama="str_replace('_', ' ', $akun['status'])" />
                </x-kampus.baris>
                <x-pengguna.lembar-mahasiswa :akun="$akun" />
            @empty
                @if (array_filter($filter))
                    <x-kampus.kosong judul="Akun tidak ditemukan">Coba nama atau NIM lain, atau kurangi saringannya.</x-kampus.kosong>
                @else
                    <x-kampus.kosong judul="Belum ada akun mahasiswa">Tambahkan satu per satu atau impor dari Excel.</x-kampus.kosong>
                @endif
            @endforelse
            <x-kampus.halaman :daftar="$mahasiswa" />
        </div>
        <x-slot:samping>
            <x-ringkasan.akun peran="mahasiswa" />
        </x-slot:samping>
    </x-kampus.belah>
@endsection

@push('modals')
    <x-pengguna.lembar-tautan :belum-aktivasi="$belumAktivasi" :angkatan="$filter['angkatan'] ?? null" />
@endpush
