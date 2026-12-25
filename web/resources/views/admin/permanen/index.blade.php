@extends('layouts.app')

@section('title', 'Pengajuan perubahan jadwal')
@section('header', 'Pengajuan')
@section('subheader', 'Peminjaman, perubahan jadwal, PJ, dan pesan mahasiswa.')

@php
    $status = collect(App\Models\PengajuanJadwalPermanen::STATUS)->mapWithKeys(fn (string $nilai) => [$nilai => ucfirst($nilai)])->all();
    $pemilih = [['label' => 'Status', 'kolom' => 'status', 'pilihan' => ['' => 'Semua status'] + $status]];
@endphp

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-pengajuan.tab kini="permanen" class="mb-5.25" />
    <x-saringan :alamat="route('admin.permanen.index')" :filter="$filter" petunjuk="Cari PJ, NIM, atau mata kuliah" :pemilih="$pemilih" />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <p class="sr-only" role="status">{{ $daftar->total() }} hasil</p>
            @forelse ($daftar as $usulan)
                <x-permanen.baris :usulan="$usulan" />
                <x-permanen.lembar :usulan="$usulan" admin />
            @empty
                @if (array_filter($filter))
                    <x-kampus.kosong judul="Tidak ada yang cocok">Coba kata atau status lain.</x-kampus.kosong>
                @else
                    <x-kampus.kosong judul="Belum ada usulan">Usulan perubahan jadwal tetap dari PJ muncul di sini.</x-kampus.kosong>
                @endif
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        </div>
        <x-slot:samping>
            <x-ringkasan.pengajuan />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
