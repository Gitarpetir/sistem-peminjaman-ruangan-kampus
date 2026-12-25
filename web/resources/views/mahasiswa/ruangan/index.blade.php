@extends('layouts.app')

@section('title', 'Ruangan')
@section('header', 'Ruangan')
@section('subheader', 'Buka satu ruangan untuk melihat fasilitas dan jadwalnya.')

@section('header-actions')
    <x-kampus.tombol jenis="kuning" :href="route('mahasiswa.ketersediaan.index')">Cek ketersediaan</x-kampus.tombol>
@endsection

@section('content')
    <x-saringan-ruangan :alamat="route('mahasiswa.ruangan.index')" :daftar-fasilitas="$daftarFasilitas" :daftar-kapasitas="$daftarKapasitas" />
    <x-rak-ruangan :ruangans="$ruangans" rute="mahasiswa.ruangan.show" :semua="route('mahasiswa.ruangan.index')" />
@endsection
