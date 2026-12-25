@extends('layouts.guest')

@section('title', 'Atur Kata Sandi')

@section('content')
    @if (! ($tokenValid ?? true))
        <div class="grid w-full max-w-105 gap-5.25">
            <div>
                <h1>Tautan Tidak Valid</h1>
                <p class="mt-3.25 text-redup">Tautan ini sudah dipakai, dicabut, atau lewat dari 24 jam. Minta tautan baru ke Admin Prodi.</p>
            </div>
            <x-kampus.tombol href="{{ route('login') }}">Ke halaman masuk</x-kampus.tombol>
        </div>
    @else
        <form class="grid w-full max-w-105 gap-5.25" method="POST" action="{{ route('password.setup.store') }}" data-aktivasi novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <h1>Halo, {{ Str::before($mahasiswa->name, ' ') }}</h1>
                <p class="mt-3.25 text-redup">Buat kata sandi untuk akun <span class="tabular-nums">{{ $mahasiswa->username }}</span>.</p>
            </div>

            <x-kampus.isian-sandi nama="password" label="Kata sandi baru" lengkap="new-password" minlength="8" />
            <p
                class="-mt-2 flex items-center gap-2 text-redup before:size-4.5 before:flex-none before:rounded-full before:border-2 before:border-kelabu before:transition-all data-lulus:text-tinta data-lulus:before:border-6 data-lulus:before:border-hijau"
                data-syarat
            >Minimal 8 karakter</p>
            <x-kampus.isian-sandi nama="password_confirmation" label="Ulangi kata sandi baru" lengkap="new-password" minlength="8" />

            <div>
                <x-kampus.galat>{{ $errors->first() }}</x-kampus.galat>
                <x-kampus.tombol class="w-full peer-[:not(:empty)]:mt-3.25" data-kirim>Simpan kata sandi</x-kampus.tombol>
            </div>
        </form>
    @endif
@endsection
