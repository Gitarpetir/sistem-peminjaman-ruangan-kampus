@extends('layouts.app')

@section('title', 'Jadwal ruangan')
@section('header', 'Jadwal ruangan')
@section('subheader', ($semester ?? 'Di luar masa semester').', waktu WITA')

@section('header-actions')
    <x-jadwal.aksi-admin />
@endsection

@section('content')
    <x-jadwal.tab-admin class="mb-8.5 max-md:mb-5.25" tab="kalender" />
    <x-papan-jadwal :alamat="route('admin.jadwal.kalender')" :$events :$ruangans :$mataKuliahs :$viewMode :$selectedDate />
@endsection
