@extends('errors.layout')

@section('code', '419')
@section('badge', 'Sesi Kedaluwarsa')
@section('tone', 'amber')
@section('heading', 'Sesi halaman telah berakhir')

@section('message')
    <p>
        Halaman terlalu lama tidak aktif atau token keamanan formulir sudah kedaluwarsa.
        Silakan muat ulang halaman untuk melanjutkan atau masuk kembali ke akun Anda.
    </p>
@endsection

@section('actions')
    @php
        $loginUrl = '/';
        try {
            if (\Illuminate\Support\Facades\Route::has('login')) {
                $loginUrl = route('login');
            }
        } catch (\Throwable) {
            $loginUrl = '/';
        }
    @endphp
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#14274e] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e3a6e] focus:outline-none focus:ring-2 focus:ring-[#275dad] focus:ring-offset-2"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
        </svg>
        <span>Muat Ulang Halaman</span>
    </button>

    <a
        href="{{ $loginUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
    >
        <span>Masuk Kembali</span>
    </a>
@endsection
