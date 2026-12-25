@extends('layouts.app')

@php($pemilik = auth()->user())

@section('title', 'Profil dan kata sandi')
@section('header', $pemilik->name)
@section('subheader', ucfirst($pemilik->role))

@section('content')
    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:grid-cols-2 max-laptop:gap-13.75 max-md:grid-cols-1">
        <section>
            <h2 class="mb-5.25">Data akun</h2>
            <dl class="grid gap-3.25">
                @foreach ($data as $label => $isi)
                    <x-kampus.butir-data :label="$label" class="wrap-anywhere whitespace-pre-line tabular-nums">{{ $isi }}</x-kampus.butir-data>
                @endforeach
            </dl>
            @if ($pemilik->role === 'mahasiswa')
                <p class="mt-8.5 text-redup">Ada data yang salah?</p>
                <x-kampus.taut :href="route('mahasiswa.kontak-admin.index', ['topik' => 'akun'])">Kirim pesan ke admin</x-kampus.taut>
            @elseif ($pemilik->role === 'dosen')
                <p class="mt-8.5 text-redup">Ada data yang salah? Hubungi Admin Prodi.</p>
            @endif
        </section>

        <section>
            <h2 class="mb-5.25">Ganti kata sandi</h2>
            <form class="grid gap-5.25" method="POST" action="{{ route('profil.kata-sandi') }}" data-kata-sandi novalidate>
                @csrf
                @method('PATCH')
                <input class="hidden" type="text" name="username" value="{{ $pemilik->username }}" autocomplete="username" aria-hidden="true" tabindex="-1" readonly>
                <x-kampus.isian-sandi nama="current_password" label="Kata sandi sekarang" />
                <x-kampus.sandi-baru />
                <div>
                    <x-kampus.galat>{{ $errors->first() }}</x-kampus.galat>
                    <x-kampus.tombol class="peer-[:not(:empty)]:mt-3.25 max-md:w-full" data-kirim>Simpan kata sandi</x-kampus.tombol>
                </div>
            </form>
        </section>
    </div>
@endsection
