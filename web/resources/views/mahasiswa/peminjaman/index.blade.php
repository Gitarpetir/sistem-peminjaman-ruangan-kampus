@extends('layouts.app')

@section('title', 'Peminjaman saya')
@section('header', 'Peminjaman saya')

@section('header-actions')
    <x-kampus.tombol jenis="kuning" :href="route('mahasiswa.peminjaman.create')">Pinjam ruangan</x-kampus.tombol>
@endsection

@section('content')
    <x-kampus.segmen
        class="mb-5.25"
        label="Tampilkan"
        :pilihan="[
            ['label' => 'Akan datang', 'url' => route('mahasiswa.peminjaman.index'), 'aktif' => ! $riwayat],
            ['label' => 'Riwayat', 'url' => route('mahasiswa.peminjaman.index', ['tab' => 'riwayat']), 'aktif' => $riwayat],
        ]"
    />

    <x-kampus.belah rapat>
        @forelse ($daftar as $pinjam)
            <x-kampus.baris-pinjam :pinjam="$pinjam" :terbuka="$pinjam->is($dibuka)" />
        @empty
            @if ($riwayat)
                <x-kampus.kosong judul="Belum ada riwayat">Peminjaman yang selesai, ditolak, atau dibatalkan muncul di sini.</x-kampus.kosong>
            @else
                <x-kampus.kosong judul="Belum ada peminjaman">
                    <p>Pengajuanmu akan muncul di sini.</p>
                    <x-kampus.tombol class="mt-5.25" :href="route('mahasiswa.ketersediaan.index')">Cari ruangan kosong</x-kampus.tombol>
                </x-kampus.kosong>
            @endif
        @endforelse

        <x-kampus.halaman :daftar="$daftar" />
        <x-slot:samping>
            <x-ringkasan.peminjaman />
        </x-slot:samping>
    </x-kampus.belah>
@endsection

@if ($dibuka && ! $daftar->contains($dibuka))
    @push('modals')
        <x-peminjaman.lembar :pinjam="$dibuka" terbuka />
    @endpush
@endif
