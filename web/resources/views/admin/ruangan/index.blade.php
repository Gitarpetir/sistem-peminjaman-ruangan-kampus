@extends('layouts.app')

@section('title', 'Ruangan')
@section('header', 'Ruangan')
@section('subheader', 'Pilih ruangan untuk mengubah data atau statusnya.')

@section('header-actions')
    <x-kampus.tombol jenis="terang" :href="route('admin.ketersediaan.index')">Cek ketersediaan</x-kampus.tombol>
    <x-kampus.tombol jenis="kuning" :href="route('admin.ruangan.create')">Tambah ruangan</x-kampus.tombol>
@endsection

@section('content')
    <x-saringan-ruangan :alamat="route('admin.ruangan.index')" :daftar-fasilitas="$daftarFasilitas" :daftar-kapasitas="$daftarKapasitas" dengan-status />
    <x-rak-ruangan :ruangans="$ruangans" rute="admin.ruangan.edit" :semua="route('admin.ruangan.index')" />
@endsection
