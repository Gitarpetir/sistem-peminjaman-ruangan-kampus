@extends('layouts.app')

@section('title', 'Jadi PJ')

@if ($isPj)
    @section('atas')
        <x-kampus.kembali :href="route('mahasiswa.pj.kelas')">Mata kuliah saya</x-kampus.kembali>
        <div class="pt-atas pb-3.25">
            <h1>Jadi PJ</h1>
            <p class="mt-3.25 text-lavender">Pilih kelas yang belum punya PJ.</p>
        </div>
    @endsection
@else
    @section('header', 'Jadi PJ')
    @section('subheader', 'Pilih kelas yang belum punya PJ.')
@endif

@section('content')
    <x-kampus.segmen
        class="mb-5.25"
        label="Tampilkan"
        :pilihan="[
            ['label' => 'Pilih kelas', 'url' => route('mahasiswa.pj.pengajuan'), 'aktif' => ! $milikSaya],
            ['label' => 'Pengajuanmu'.($jumlahMenunggu ? ' ('.$jumlahMenunggu.')' : ''), 'url' => route('mahasiswa.pj.pengajuan', ['tab' => 'saya']), 'aktif' => $milikSaya],
        ]"
    />

    <x-kampus.belah rapat>
        @if ($milikSaya)
            @forelse ($daftar as $pengajuan)
                <x-pj.baris-kelas :kelas="$pengajuan->kelas" :keterangan="'Diajukan '.$pengajuan->created_at->locale('id')->translatedFormat('j F Y')" :status="$pengajuan->status" :lembar="'pengajuan-'.$pengajuan->id" />
                <x-pj.lembar-pengajuan :pengajuan="$pengajuan" :terbuka="$pengajuan->id === request()->integer('buka')" />
            @empty
                <x-kampus.kosong judul="Belum ada pengajuan">Kelas yang kamu ajukan dan keputusannya muncul di sini.</x-kampus.kosong>
            @endforelse
            <x-kampus.halaman :daftar="$daftar" />
        @elseif (! $semester)
            <x-kampus.kosong judul="Belum ada semester aktif">Pengajuan PJ dibuka setelah Admin Prodi mengaktifkan semester.</x-kampus.kosong>
        @else
            <x-saringan :alamat="route('mahasiswa.pj.pengajuan')" :filter="$filter" petunjuk="Cari mata kuliah atau kelas" />

            <div data-segar="hasil">
                <p class="sr-only" role="status">{{ $daftar->total() }} kelas</p>
                @forelse ($daftar as $kelas)
                    <x-pj.baris-kelas :kelas="$kelas" :keterangan="$kelas->ringkasan_jadwal" :status="$kelas->pengajuanPj->isNotEmpty() ? 'Menunggu' : 'Belum ada PJ'" :lembar="'calon-'.$kelas->id" />
                    <x-pj.lembar-calon :kelas="$kelas" />
                @empty
                    @if (filled($filter['q']))
                        <x-kampus.kosong judul="Tidak ada kelas yang cocok">Coba kata lain. Kelas yang sudah punya PJ tidak ditampilkan.</x-kampus.kosong>
                    @else
                        <x-kampus.kosong judul="Semua kelas sudah punya PJ">Kelas muncul lagi di sini kalau PJ-nya berhenti.</x-kampus.kosong>
                    @endif
                @endforelse
                <x-kampus.halaman :daftar="$daftar" />
            </div>
        @endif
        <x-slot:samping>
            <x-kampus.panel judul="Tugas PJ" satuan="Satu kelas dipegang satu mahasiswa." pintu>
                <x-kampus.langkah judul="Yang bisa kamu lakukan" :daftar="[
                    'Memindahkan satu pertemuan ke waktu atau ruangan lain.',
                    'Mengusulkan perubahan jadwal sampai akhir semester ke Admin Prodi.',
                    'Berhenti kapan saja kalau tidak bisa melanjutkan.',
                ]" />
            </x-kampus.panel>
        </x-slot:samping>
    </x-kampus.belah>
@endsection
