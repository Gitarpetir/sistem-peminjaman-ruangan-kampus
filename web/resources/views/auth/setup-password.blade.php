@extends('layouts.guest')

@section('title', 'Atur Kata Sandi')

@section('content')
    @if (! ($tokenValid ?? true))
        <div class="tumpuk">
            <div>
                <h1>Tautan Tidak Valid</h1>
                <p class="redup">Tautan ini sudah dipakai, dicabut, atau lewat dari 24 jam. Minta tautan baru ke Admin Prodi.</p>
            </div>
            <a class="tombol" href="{{ route('login') }}">Ke halaman masuk</a>
        </div>
    @else
        <form class="tumpuk" method="POST" action="{{ route('password.setup.store') }}" data-aktivasi novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <h1>Halo, {{ Str::before($mahasiswa->name, ' ') }}</h1>
                <p class="redup">Buat kata sandi untuk akun <span class="angka">{{ $mahasiswa->username }}</span>.</p>
            </div>

            <x-kampus.isian-sandi nama="password" label="Kata sandi baru" lengkap="new-password" minlength="8" />
            <ul class="syarat">
                <li data-syarat>Minimal 8 karakter</li>
            </ul>
            <x-kampus.isian-sandi nama="password_confirmation" label="Ulangi kata sandi baru" lengkap="new-password" minlength="8" />

            <div>
                <p class="galat" data-galat role="alert">{{ $errors->first() }}</p>
                <button class="tombol">Simpan kata sandi</button>
            </div>
        </form>
    @endif
@endsection
