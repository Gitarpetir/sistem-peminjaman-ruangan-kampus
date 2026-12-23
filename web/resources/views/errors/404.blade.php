@extends('errors.layout')

@section('code', '404')
@section('badge', 'Halaman Tidak Ditemukan')
@section('tone', 'sky')
@section('heading', 'Halaman yang Anda cari tidak ditemukan')

@section('message')
    <p>
        Alamat tautan mungkin salah ketik, halaman telah dipindahkan, atau data ruangan dan jadwal yang diminta sudah tidak tersedia.
    </p>
@endsection
