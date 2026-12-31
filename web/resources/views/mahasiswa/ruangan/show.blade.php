@extends('layouts.app')

@inject('ketersediaan', 'App\Services\KetersediaanService')

@section('title', $ruangan->nama)

@php
    $lab = $ruangan->jenis === 'laboratorium';
    $urlPinjam = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create', ['ruangan_id' => $ruangan->id]) : null;
@endphp

@section('atas')
    <x-kampus.kembali :href="$kembali">Semua ruangan</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $ruangan->nama }}</h1>
        <p class="mt-3.25 text-lavender">{{ $ruangan->nama_jenis }}, {{ $ruangan->kapasitas }} orang</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah>
        <x-kampus.gambar-ruang class="aspect-[1.618] rounded-34" :lab="$lab" :padam="! $ruangan->is_aktif" />

        <x-slot:samping>
            <div class="grid gap-8.5">
                @unless ($ruangan->is_aktif)
                    <x-kampus.pesan jenis="awas">Ruangan sedang nonaktif, jadi belum menerima jadwal atau peminjaman baru.</x-kampus.pesan>
                @endunless

                <dl class="grid gap-5.25 md:max-lg:grid-cols-2">
                    <x-kampus.butir-data :label="$ruangan->is_aktif ? 'Saat ini' : 'Status'">
                        @if ($ruangan->is_aktif)
                            <x-kampus.tanda-ruang class="mt-1.25" :pemakaian="$ketersediaan->pemakaianHariIni(collect([$ruangan]))[$ruangan->id]" />
                        @else
                            <x-kampus.status nama="Nonaktif" />
                        @endif
                    </x-kampus.butir-data>
                    @if ($ruangan->kode && strcasecmp($ruangan->kode, $ruangan->nama) !== 0)
                        <x-kampus.butir-data label="Kode">{{ $ruangan->kode }}</x-kampus.butir-data>
                    @endif
                    <x-kampus.butir-data label="Komputer">{{ $ruangan->jumlah_komputer ? "{$ruangan->jumlah_komputer} unit" : 'Tidak ada' }}</x-kampus.butir-data>
                    <x-kampus.butir-data label="Fasilitas">{{ $ruangan->fasilitas->pluck('nama')->implode(', ') ?: 'Belum dicatat' }}</x-kampus.butir-data>
                    <x-kampus.butir-data label="Jam buka">
                        {{ $lab ? 'Senin–Sabtu' : 'Senin–Jumat' }}, 06.00–18.00 WITA
                        @unless ($lab)
                            <span class="block font-normal text-redup">Sabtu digunakan untuk perkuliahan mahasiswa magister.</span>
                        @endunless
                    </x-kampus.butir-data>
                </dl>

                <div class="grid gap-2">
                    @if ($ruangan->is_aktif)
                        <x-kampus.tombol :href="route('mahasiswa.ketersediaan.index', ['ruangan_id' => $ruangan->id])">Cek ketersediaan</x-kampus.tombol>
                        @if ($urlPinjam)
                            <x-kampus.tombol jenis="polos" :href="$urlPinjam">Pinjam ruangan</x-kampus.tombol>
                        @endif
                    @endif
                    <x-kampus.tombol jenis="polos" :href="route('mahasiswa.jadwal.index', ['view' => 'mingguan', 'ruangan_id' => $ruangan->id])">Lihat jadwal seminggu</x-kampus.tombol>
                </div>
            </div>
        </x-slot:samping>
    </x-kampus.belah>
@endsection
