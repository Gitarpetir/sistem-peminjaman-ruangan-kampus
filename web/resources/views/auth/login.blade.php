@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <form class="tumpuk" method="POST" action="{{ route('login.store') }}" data-masuk data-tujuan="{{ url('/') }}" novalidate>
        @csrf

        <div>
            <p class="nama-situs">Peminjaman Ruangan Kampus</p>
            <h1>Masuk</h1>
        </div>

        @if ($pesan = session('status') ?? session('success'))
            <p class="pesan" role="status">{{ $pesan }}</p>
        @endif

        <div class="isian">
            <label for="username">NIM atau NIP</label>
            <input
                id="username"
                name="username"
                type="text"
                value="{{ old('username') }}"
                maxlength="30"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
                @error('username') aria-invalid="true" @enderror
            >
        </div>

        <x-kampus.isian-sandi nama="password" label="Kata sandi" />

        <div>
            <p class="galat" data-galat role="alert">{{ $errors->first() ?: session('error') ?? session('warning') }}</p>
            <button class="tombol">Masuk</button>
            <p class="redup kecil">Belum punya akses? Hubungi Admin Prodi.</p>
        </div>
    </form>
@endsection
