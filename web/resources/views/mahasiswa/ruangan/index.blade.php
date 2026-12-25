@extends('layouts.app')

@section('title', 'Ruangan')
@section('header', 'Ruangan')
@section('subheader', 'Buka satu ruangan untuk melihat fasilitas dan jadwalnya.')

@section('header-actions')
    <x-kampus.tombol jenis="kuning" :href="route('mahasiswa.ketersediaan.index')">Cek ketersediaan</x-kampus.tombol>
@endsection

@section('content')
    <x-saringan-ruangan :alamat="route('mahasiswa.ruangan.index')" :daftar-fasilitas="$daftarFasilitas" :daftar-kapasitas="$daftarKapasitas" />

    <div data-segar="hasil">
        <p class="sr-only" role="status">{{ $ruangans->count() }} ruangan ditemukan</p>
        @if ($ruangans->isEmpty())
            <x-kampus.kosong judul="Tidak ada ruangan yang cocok">
                <p>Coba kata lain atau kurangi saringannya.</p>
                <x-kampus.tombol jenis="polos" class="mt-5.25 bg-white" :href="route('mahasiswa.ruangan.index')">Tampilkan semua</x-kampus.tombol>
            </x-kampus.kosong>
        @else
            <div class="grid grid-cols-4 gap-5.25 max-laptop:grid-cols-2 max-md:gap-3.25">
                @foreach ($ruangans as $ruangan)
                    <x-kampus.kartu-ruang :ruangan="$ruangan" :href="route('mahasiswa.ruangan.show', $ruangan)" />
                @endforeach
            </div>
        @endif
    </div>
@endsection
