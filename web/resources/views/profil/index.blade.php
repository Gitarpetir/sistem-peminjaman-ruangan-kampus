@extends('layouts.app')

@php($pemilik = auth()->user())

@section('title', 'Profil dan kata sandi')
@section('header', $pemilik->name)
@section('subheader', ucfirst($pemilik->role))

@section('content')
    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:grid-cols-2 max-laptop:gap-13.75 max-md:grid-cols-1">
        <x-kampus.panel class="static!" :judul="ucfirst($pemilik->role)">
            <div class="flex items-center gap-5.25 max-xs:grid">
                <span class="grid size-22.25 flex-none place-items-center rounded-full bg-kuning font-judul text-[33px] font-semibold text-tinta" aria-hidden="true">{{ Str::of($pemilik->name)->explode(' ')->filter()->take(2)->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('') }}</span>
                <p class="font-judul text-bagian leading-[1.2] font-semibold wrap-anywhere">{{ $pemilik->name }}</p>
            </div>
            <dl class="grid grid-cols-2 gap-5.25 border-t border-white/20 pt-5.25 max-laptop:grid-cols-1">
                @foreach ($data as $label => $isi)
                    <x-kampus.butir-data :label="$label" class="wrap-anywhere whitespace-pre-line tabular-nums">{{ $isi }}</x-kampus.butir-data>
                @endforeach
            </dl>
            @if ($pemilik->role === 'mahasiswa')
                <div class="flex flex-wrap items-center gap-x-5.25 gap-y-2">
                    <p class="text-lavender">Ada data yang salah?</p>
                    <x-kampus.tombol jenis="terang" :href="route('mahasiswa.kontak-admin.index', ['topik' => 'akun'])">Kirim pesan ke admin</x-kampus.tombol>
                </div>
            @elseif ($pemilik->role === 'dosen')
                <p class="text-lavender">Ada data yang salah? Hubungi Admin Prodi.</p>
            @endif
        </x-kampus.panel>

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
