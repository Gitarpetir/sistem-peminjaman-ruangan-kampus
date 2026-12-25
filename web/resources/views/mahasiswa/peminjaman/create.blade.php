@extends('layouts.app')

@section('title', 'Pinjam ruangan')

@section('atas')
    <x-kampus.kembali :href="route('mahasiswa.peminjaman.index')">Peminjaman saya</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Pinjam ruangan</h1>
        <p class="mt-3.25 text-lavender">Pintunya terbuka kalau ruangannya kosong.</p>
    </div>
@endsection

@section('content')
    @if ($ruangans->isEmpty())
        <x-kampus.kosong judul="Belum ada ruangan aktif">Peminjaman bisa diajukan setelah Admin Prodi mengaktifkan ruangan.</x-kampus.kosong>
    @else
        <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1">
            <form class="grid gap-8.5" method="POST" action="{{ route('mahasiswa.peminjaman.store') }}" data-isian-waktu data-pinjam="{{ route('mahasiswa.peminjaman.pratinjau') }}">
                @csrf
                <div class="flex items-center gap-3.25">
                    <x-kampus.kotak-inisial :nama="auth()->user()->name" />
                    <span class="leading-[1.45]">
                        <b class="block font-semibold">{{ auth()->user()->name }}</b>
                        <span class="text-redup tabular-nums">{{ auth()->user()->username }}</span>
                    </span>
                </div>

                <div class="grid gap-2">
                    <div class="grid grid-cols-[1.618fr_1fr_1fr] gap-3.25 max-laptop:grid-cols-2">
                        <x-kampus.isian-tanggal class="max-laptop:col-span-full" nama="tanggal" label="Tanggal" :kini="old('tanggal', $awal['tanggal'])" />
                        <x-kampus.isian-jam nama="jam_mulai" label="Jam mulai" :kini="old('jam_mulai', $awal['jam_mulai'])" />
                        <x-kampus.isian-jam nama="jam_selesai" label="Jam selesai" :kini="old('jam_selesai', $awal['jam_selesai'])" />
                    </div>
                    @foreach (['tanggal', 'jam_mulai', 'jam_selesai'] as $kolom)
                        <x-kampus.salah :nama="$kolom" />
                    @endforeach
                </div>

                <x-kampus.pilih-ruang :ruangans="$ruangans" :kini="old('ruangan_id', $awal['ruangan_id'])" />

                <div class="grid gap-2">
                    <x-kampus.uraian nama="keperluan" label="Keperluan" placeholder="Contoh: latihan presentasi kelompok" required maxlength="1000" data-tanpa-periksa>{{ old('keperluan') }}</x-kampus.uraian>
                    <x-kampus.salah nama="keperluan" />
                    <small class="text-kecil text-redup">Hanya kamu dan Admin Prodi yang bisa membacanya.</small>
                </div>

                <div class="grid justify-items-start gap-2">
                    <p class="font-medium text-merah empty:hidden" data-halangan></p>
                    <x-kampus.tombol class="max-md:w-full">Kirim pengajuan</x-kampus.tombol>
                </div>
            </form>

            <x-kampus.pratinjau-pintu petunjuk="Pilih ruangan yang ingin dipinjam." />
        </div>
    @endif
@endsection
