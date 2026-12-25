@extends('errors.layout')

@section('code', '419')
@section('badge', 'Sesi Kedaluwarsa')
@section('heading', 'Sesi sudah berakhir')

@section('message')
    <p>Halaman ini terlalu lama terbuka. Muat ulang, lalu isi formulirnya sekali lagi.</p>
@endsection

@section('actions')
    <x-kampus.tombol href="{{ url()->previous('/') }}">Muat ulang</x-kampus.tombol>
@endsection
