@extends('layouts.app')

@section('title', 'Kontak admin')
@section('header', 'Kontak admin')
@section('subheader', 'Ceritakan yang perlu diperbaiki.')

@php
    $susun = fn (array $pilihan) => collect($pilihan)->map(fn (string $teks, string|int $nilai) => ['nilai' => $nilai, 'teks' => $teks])->values()->all();
@endphp

@section('content')
    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] items-start gap-antar max-laptop:grid-cols-1 max-laptop:gap-13.75">
        <form class="group/kontak grid gap-5.25" method="POST" action="{{ route('mahasiswa.kontak-admin.store') }}">
            @csrf
            <div class="grid gap-2">
                <span class="font-semibold">Topik</span>
                <x-kampus.pemilih label="Topik" nama="topik" :pilihan="$susun(App\Models\KontakAdmin::TOPIK)" :kini="old('topik', request()->query('topik') === 'akun' ? 'akun' : 'pj')" />
                <x-kampus.salah nama="topik" />
            </div>
            @if ($kelas)
                <div class="hidden gap-2 group-has-[input[name=topik][value=pj]]/kontak:grid">
                    <span class="font-semibold">Kelas</span>
                    <x-kampus.pemilih label="Kelas" nama="penugasan_id" :pilihan="$susun(['' => 'Pilih kelas'] + $kelas)" :kini="old('penugasan_id', '')" />
                    <x-kampus.salah nama="penugasan_id" />
                </div>
            @endif
            <div class="grid gap-2">
                <x-kampus.uraian nama="pesan" label="Pesan" placeholder="Contoh: nama saya salah tercatat sebagai PJ" required maxlength="2000">{{ old('pesan') }}</x-kampus.uraian>
                <x-kampus.salah nama="pesan" />
            </div>
            <x-kampus.tombol class="justify-self-start max-md:w-full">Kirim pesan</x-kampus.tombol>
        </form>

        <section data-segar="hasil">
            <h2 class="mb-3.25">Pesanmu</h2>
            @forelse ($daftar as $pesan)
                <x-kontak.baris :pesan="$pesan" />
                <x-kontak.lembar :pesan="$pesan" :terbuka="$pesan->id === request()->integer('buka')" />
            @empty
                <x-kampus.kosong judul="Belum ada pesan">Pesan dan balasannya akan muncul di sini.</x-kampus.kosong>
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        </section>
    </div>
@endsection
