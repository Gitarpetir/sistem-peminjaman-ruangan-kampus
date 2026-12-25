@extends('layouts.app')

@section('title', 'Pengguna')
@section('header', 'Pengguna')
@section('subheader', 'Akun mahasiswa dan dosen Teknologi Informasi.')

@section('header-actions')
    <x-kampus.tombol jenis="kuning" :href="route('admin.dosen.create')">Tambah dosen</x-kampus.tombol>
@endsection

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-pengguna.tab class="mb-5.25" tab="dosen" />

    <x-saringan :alamat="route('admin.dosen.index')" :filter="$filter" petunjuk="Cari nama atau NIP" :pemilih="[
        ['label' => 'Status', 'kolom' => 'status', 'pilihan' => ['' => 'Semua status', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
    ]" />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <p class="sr-only" role="status">{{ $dosen->total() }} dosen</p>
            @forelse ($dosen as $akun)
                <x-kampus.baris :judul="$akun['nama']" :keterangan="$akun['nip']" :data-buka="'akun-'.$akun['id']" aria-haspopup="dialog">
                    <x-slot:kotak>
                        <x-kampus.kotak-inisial :nama="$akun['nama']" />
                    </x-slot:kotak>
                    <x-kampus.status class="max-md:col-start-2" :nama="$akun['status']" />
                </x-kampus.baris>
                <x-kampus.lembar :id="'akun-'.$akun['id']" :judul="$akun['nama']" :label="ucfirst($akun['status'])">
                    <dl class="grid gap-3.25 wrap-anywhere">
                        <x-kampus.butir-data label="NIP">{{ $akun['nip'] }}</x-kampus.butir-data>
                        <x-kampus.butir-data label="Email">{{ $akun['email'] ?? 'Belum diisi' }}</x-kampus.butir-data>
                    </dl>
                    <div class="grid gap-2">
                        @unless ($akun['is_active'])
                            <x-pengguna.ubah-status :alamat="route('admin.dosen.status', $akun['id'])" aktifkan>
                                <p class="mb-2 text-redup">Akun nonaktif tidak bisa masuk.</p>
                                <x-kampus.tombol>Aktifkan akun</x-kampus.tombol>
                            </x-pengguna.ubah-status>
                        @endunless
                        <x-kampus.tombol jenis="polos" :href="route('admin.dosen.edit', $akun['id'])">Ubah akun</x-kampus.tombol>
                        <x-kampus.tombol jenis="polos" :href="route('admin.dosen.password.edit', $akun['id'])">Ganti kata sandi</x-kampus.tombol>
                    </div>
                </x-kampus.lembar>
            @empty
                @if (array_filter($filter))
                    <x-kampus.kosong judul="Akun tidak ditemukan">Coba nama atau NIP lain, atau kurangi saringannya.</x-kampus.kosong>
                @else
                    <x-kampus.kosong judul="Belum ada akun dosen">Tambahkan dosen supaya bisa melihat jadwal.</x-kampus.kosong>
                @endif
            @endforelse
            <x-kampus.halaman :daftar="$dosen" />
        </div>
        <x-slot:samping>
            <x-ringkasan.akun peran="dosen" />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
