@extends('layouts.app')

@section('title', 'Riwayat')

@php
    $keterangan = $admin ? 'Siapa mengubah apa, dan kapan. Catatan ini tidak bisa dihapus.' : 'Peminjaman, pengajuan PJ, dan perubahan jadwalmu.';
    $alamat = url()->current();
    $pemilih = [
        ['label' => 'Jenis', 'kolom' => 'jenis', 'pilihan' => ['' => 'Semua jenis'] + $pilihan['jenis']],
        ['label' => 'Ruangan', 'kolom' => 'ruangan_id', 'pilihan' => ['' => 'Semua ruangan'] + $pilihan['ruangan']],
        ['label' => 'Semester', 'kolom' => 'semester_id', 'pilihan' => ['' => 'Semua semester'] + $pilihan['semester']],
    ];
@endphp

@if ($admin)
    @section('header', 'Riwayat')
    @section('subheader', $keterangan)
@else
    @section('atas')
        <x-kampus.kembali :href="route('mahasiswa.peminjaman.index')">Peminjaman saya</x-kampus.kembali>
        <div class="pt-atas pb-3.25">
            <h1>Riwayat</h1>
            <p class="mt-3.25 text-lavender">{{ $keterangan }}</p>
        </div>
    @endsection
@endif

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-saringan :alamat="$alamat" :filter="$filter" :petunjuk="$admin ? 'Cari nama, NIM, atau NIP' : null" :pemilih="$pemilih" tanggal="tanggal" ringkas />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <div class="mb-2 flex min-h-11 items-center justify-between gap-3.25 text-redup">
                <p role="status">{{ $daftar->total() }} catatan</p>
                @if (array_filter($filter))
                    <x-kampus.taut :href="$alamat" data-tetap>Hapus saringan</x-kampus.taut>
                @endif
            </div>
            @forelse ($daftar as $catatan)
                <x-riwayat.catatan :catatan="$catatan" />
            @empty
                @if (array_filter($filter))
                    <x-kampus.kosong judul="Tidak ada catatan yang cocok">Coba kurangi saringannya.</x-kampus.kosong>
                @else
                    <x-kampus.kosong judul="Belum ada riwayat">{{ $admin ? 'Setiap perubahan akan tercatat di sini.' : 'Peminjaman dan pengajuanmu akan tercatat di sini.' }}</x-kampus.kosong>
                @endif
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        </div>
        <x-slot:samping>
            <x-ringkasan.aktivitas />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
