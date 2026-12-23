@extends('errors.layout')

@section('code', '403')
@section('badge', 'Akses Ditolak')
@section('tone', 'rose')
@section('heading', 'Anda tidak memiliki izin mengakses halaman ini')

@section('message')
    <p>
        Halaman atau tindakan yang Anda buka hanya tersedia untuk peran pengguna yang berwenang.
        Jika Anda merasa ini kekeliruan hak akses atau penugasan PJ Mata Kuliah, silakan hubungi Admin Prodi.
    </p>
@endsection
