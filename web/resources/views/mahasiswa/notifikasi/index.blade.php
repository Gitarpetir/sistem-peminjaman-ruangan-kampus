@extends('layouts.app')
@inject('layanan', 'App\Services\NotifikasiService')

@section('title', 'Notifikasi')
@section('header', 'Notifikasi')
@section('subheader', 'Keputusan admin dan perubahan peminjaman atau tugas PJ-mu.')

@section('content')
    <x-kampus.belah rapat>
        <div data-tandai-dibaca="{{ route('mahasiswa.notifikasi.dibaca') }}">
            @forelse ($daftar as $notifikasi)
                <x-notifikasi.baris :notifikasi="$notifikasi" :tujuan="$layanan->tujuan($notifikasi)" />
            @empty
                <x-kampus.kosong judul="Belum ada notifikasi">Keputusan admin dan perubahan peminjamanmu muncul di sini.</x-kampus.kosong>
            @endforelse
        </div>
        <x-kampus.halaman :daftar="$daftar" />
        <x-slot:samping>
            <x-ringkasan.peminjaman />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
