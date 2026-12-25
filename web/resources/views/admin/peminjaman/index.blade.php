@extends('layouts.app')

@section('title', 'Pengajuan peminjaman')
@section('header', 'Pengajuan')
@section('subheader', 'Peminjaman, perubahan jadwal, PJ, dan pesan mahasiswa.')

@php
    $status = collect(App\Models\Peminjaman::STATUS)->mapWithKeys(fn (string $nilai) => [$nilai => ucfirst($nilai)])->all();
    $pemilih = [
        ['label' => 'Status', 'kolom' => 'status', 'pilihan' => ['' => 'Semua status'] + $status],
        ['label' => 'Ruangan', 'kolom' => 'ruangan_id', 'pilihan' => ['' => 'Semua ruangan'] + $ruangans->pluck('nama', 'id')->all()],
    ];
@endphp

@section('content')
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-pengajuan.tab kini="peminjaman" class="mb-5.25" />
    <x-saringan :alamat="route('admin.peminjaman.index')" :filter="$filter" petunjuk="Cari pemohon, NIM, atau keperluan" :pemilih="$pemilih" />

    <x-kampus.belah rapat>
        <div data-segar="hasil">
            <p class="sr-only" role="status">{{ $daftar->total() }} hasil</p>
            @forelse ($daftar as $pinjam)
                <x-kampus.baris
                    :judul="Str::limit($pinjam->keperluan, 80)"
                    :keterangan="$pinjam->pemohon->name.', '.$pinjam->tanggal->locale('id')->translatedFormat('l').' '.$pinjam->rentang_jam.' di '.$pinjam->ruangan->nama"
                    :data-buka="'pinjam-'.$pinjam->id"
                    aria-haspopup="dialog"
                >
                    <x-slot:kotak>
                        <x-kampus.kotak-tanggal :tanggal="$pinjam->tanggal" class="group-hover:bg-white max-md:row-span-2 max-md:w-14" />
                    </x-slot:kotak>
                    <x-kampus.status class="max-md:col-start-2" :nama="$pinjam->status_kini" />
                </x-kampus.baris>
                <x-peminjaman.lembar-admin :pinjam="$pinjam" :terbuka="$pinjam->is($dibuka)" />
            @empty
                <x-kampus.kosong judul="{{ array_filter($filter) ? 'Tidak ada yang cocok' : 'Belum ada pengajuan' }}">{{ array_filter($filter) ? 'Coba kata lain atau kurangi saringannya.' : 'Pengajuan peminjaman dari mahasiswa akan muncul di sini.' }}</x-kampus.kosong>
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        </div>
        <x-slot:samping>
            <x-ringkasan.pengajuan />
        </x-slot:samping>
    </x-kampus.belah>

    @if ($dibuka && ! $daftar->contains($dibuka))
        <x-peminjaman.lembar-admin :pinjam="$dibuka" terbuka />
    @endif
@endsection
