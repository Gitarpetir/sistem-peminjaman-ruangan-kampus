@extends('layouts.app')

@section('title', 'Jadwal ruangan')
@section('header', 'Jadwal ruangan')
@section('subheader', ($semester ?? 'Di luar masa semester').', waktu WITA')

@section('content')
    <x-papan-jadwal :alamat="route('dosen.jadwal.index')" :$events :$ruangans :$mataKuliahs :$viewMode :$selectedDate />
@endsection
