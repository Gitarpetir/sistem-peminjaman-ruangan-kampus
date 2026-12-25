@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <form class="grid w-full max-w-105 gap-5.25" method="POST" action="{{ route('login.store') }}" data-masuk data-tujuan="{{ url('/') }}" novalidate>
        @csrf

        <div>
            <p class="mb-3.25 font-judul text-sub leading-[1.2] font-semibold text-biru max-xs:text-[16px]">Peminjaman Ruangan Kampus</p>
            <h1>Masuk</h1>
        </div>

        @if ($pesan = session('status') ?? session('success'))
            <x-kampus.pesan role="status">{{ $pesan }}</x-kampus.pesan>
        @endif

        <x-kampus.isian label="NIM atau NIP" untuk="username">
            <x-kampus.masukan
                nama="username"
                type="text"
                :value="old('username')"
                maxlength="30"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
            />
        </x-kampus.isian>

        <x-kampus.isian-sandi nama="password" label="Kata sandi" />

        <div>
            <x-kampus.galat>{{ $errors->first() ?: session('error') ?? session('warning') }}</x-kampus.galat>
            <x-kampus.tombol class="w-full peer-[:not(:empty)]:mt-3.25" data-kirim>Masuk</x-kampus.tombol>
            <p class="mt-3.25 text-kecil text-redup">Belum punya akses atau lupa kata sandi? Hubungi Admin Prodi.</p>
        </div>
    </form>
@endsection
