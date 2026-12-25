@extends('layouts.app')

@php
    $ubahSandi ??= false;
    $denganSandi = ! $dosen || $ubahSandi;
    $bisaDinonaktifkan = ! $ubahSandi && ($dosen['is_active'] ?? false);
    $rute = $ubahSandi ? 'password' : ($dosen ? 'update' : 'store');
    $judul = $ubahSandi ? 'Ganti kata sandi' : ($dosen ? 'Ubah akun' : 'Tambah dosen');
    $simpan = $ubahSandi ? 'Simpan kata sandi' : ($dosen ? 'Simpan perubahan' : 'Simpan akun');
@endphp

@section('title', $judul)

@section('atas')
    <x-kampus.kembali :href="route('admin.dosen.index')">Semua dosen</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $judul }}</h1>
        <p class="mt-3.25 text-lavender">{{ $dosen ? $dosen['nama'] : 'Dosen masuk dengan NIP dan hanya bisa melihat jadwal.' }}</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah>
        <form class="grid gap-5.25" method="POST" action="{{ route('admin.dosen.'.$rute, $dosen['id'] ?? []) }}" @if ($denganSandi) data-kata-sandi @endif>
            @csrf
            @if ($dosen)
                @method($ubahSandi ? 'PATCH' : 'PUT')
            @endif

            @unless ($ubahSandi)
                <x-kampus.isian-teks nama="nama" label="Nama lengkap" :nilai="$dosen['nama'] ?? null" maxlength="150" required />
                <x-kampus.isian-teks nama="nip" label="NIP" :nilai="$dosen['nip'] ?? null" inputmode="numeric" maxlength="30" required />
                <x-kampus.isian-teks nama="email" label="Email (boleh kosong)" :nilai="$dosen['email'] ?? null" type="email" maxlength="150" />
            @endunless

            @if ($denganSandi)
                <x-kampus.sandi-baru />
                <p class="text-redup">Berikan kata sandi ini langsung ke dosen yang bersangkutan.</p>
            @endif

            <div>
                <x-kampus.galat>{{ $errors->first('password') }}</x-kampus.galat>
                <div class="flex flex-wrap gap-2 peer-[:not(:empty)]:mt-3.25 max-md:grid">
                    <x-kampus.tombol data-kirim>{{ $simpan }}</x-kampus.tombol>
                    @if ($bisaDinonaktifkan)
                        <x-kampus.tombol type="button" jenis="polos" data-buka="nonaktifkan-akun">Nonaktifkan akun</x-kampus.tombol>
                    @endif
                </div>
            </div>
        </form>
        <x-slot:samping>
            <x-pengguna.kartu class="max-lg:hidden" peran="dosen" label="NIP" :nama="old('nama', $dosen['nama'] ?? null)" :nomor="old('nip', $dosen['nip'] ?? null)" :kolom="$ubahSandi ? null : 'nip'" />
        </x-slot:samping>
    </x-kampus.belah>
@endsection

@if ($bisaDinonaktifkan)
    @push('modals')
        <x-pengguna.nonaktifkan :nama="$dosen['nama']" :alamat="route('admin.dosen.status', $dosen['id'])" />
    @endpush
@endif
