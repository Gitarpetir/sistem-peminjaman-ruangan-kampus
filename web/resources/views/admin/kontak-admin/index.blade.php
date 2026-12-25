@extends('layouts.app')

@section('title', 'Pesan mahasiswa')
@section('header', 'Pengajuan')
@section('subheader', 'Peminjaman, perubahan jadwal, PJ, dan pesan mahasiswa.')

@php($pemilih = [
    ['label' => 'Status', 'kolom' => 'status', 'pilihan' => ['' => 'Semua status'] + App\Models\KontakAdmin::STATUS],
    ['label' => 'Topik', 'kolom' => 'topik', 'pilihan' => ['' => 'Semua topik'] + App\Models\KontakAdmin::TOPIK],
])

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-pengajuan.tab kini="pesan" class="mb-5.25" />
    <x-saringan :alamat="route('admin.kontak-admin.index')" :filter="$filter" petunjuk="Cari nama, NIM, atau isi pesan" :pemilih="$pemilih" />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <p class="sr-only" role="status">{{ $daftar->total() }} hasil</p>
            @forelse ($daftar as $pesan)
                <x-kontak.baris :pesan="$pesan" admin />
                <x-kontak.lembar :pesan="$pesan" admin />
            @empty
                @if (array_filter($filter))
                    <x-kampus.kosong judul="Tidak ada yang cocok">Coba kata lain atau kurangi saringannya.</x-kampus.kosong>
                @else
                    <x-kampus.kosong judul="Belum ada pesan">Pesan dari mahasiswa akan muncul di sini.</x-kampus.kosong>
                @endif
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        </div>
        <x-slot:samping>
            <x-ringkasan.pengajuan />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
