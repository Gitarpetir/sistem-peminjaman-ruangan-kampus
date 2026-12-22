@extends('layouts.app')

@section('title', 'Kontak Admin Prodi')
@section('header', 'Kontak Admin Prodi')
@section('subheader', 'Program Studi S1 Teknologi Informasi')

@section('content')
    <section class="card max-w-3xl space-y-4 p-5 sm:p-7">
        <h2 class="font-bold text-[#14274e]">Informasi kontak resmi</h2>
        <x-alert type="info" :dismissible="false">Informasi kontak Admin Prodi belum tersedia.</x-alert>
        @if ($admin)
            <p class="text-sm text-slate-600">Penyimpanan kontak resmi belum tersedia. Informasi kontak belum dapat diubah melalui aplikasi.</p>
        @else
            <p class="text-sm text-slate-600">Jika penugasan PJ keliru, siapkan nama mata kuliah, kelas atau paralel, dan semester saat menghubungi Admin Prodi.</p>
        @endif
    </section>
@endsection
