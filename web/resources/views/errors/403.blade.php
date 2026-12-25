@extends('errors.layout')

@section('code', '403')
@section('badge', 'Akses Ditolak')
@section('heading', 'Pintu ini bukan untukmu')

@section('message')
    <p>Halaman ini hanya bisa dibuka oleh peran tertentu. Kalau menurutmu ini keliru, hubungi Admin Prodi.</p>
@endsection
