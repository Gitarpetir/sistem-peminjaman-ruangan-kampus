@extends('layouts.app')

@section('title', 'Jadwal ruangan')
@section('header', 'Jadwal ruangan')
@section('subheader', ($semester ?? 'Di luar masa semester').', waktu WITA')

@if (Route::has('mahasiswa.peminjaman.create'))
    @section('header-actions')
        <x-kampus.tombol jenis="kuning" :href="route('mahasiswa.peminjaman.create')">Pinjam ruangan</x-kampus.tombol>
    @endsection
@endif

@section('content')
    <x-papan-jadwal :alamat="route('mahasiswa.jadwal.index')" :$events :$ruangans :$mataKuliahs :$viewMode :$selectedDate />
@endsection
