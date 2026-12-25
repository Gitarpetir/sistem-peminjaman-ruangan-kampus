@extends('layouts.app')

@section('title', 'Kelas')
@section('header', 'Kelas')
@section('subheader', 'Kelas dan paralel yang dibuka setiap semester.')

@php
    $tanpaPj = (bool) ($filter['tanpa_pj'] ?? false);
    $disaring = $tanpaPj || filled($filter['q'] ?? null);
    $urlTanpaPj = route('admin.kelas.index', array_filter([...$filter, 'tanpa_pj' => $tanpaPj ? null : 1]));
@endphp

@if ($semesters->isNotEmpty())
    @section('header-actions')
        <x-kampus.tombol jenis="kuning" :href="route('admin.kelas.create', ['semester_id' => $filter['semester_id']])">Tambah kelas</x-kampus.tombol>
    @endsection
@endif

@section('content')
    <x-kelas.tab class="mb-5.25" tab="kelas" />

    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    @if ($semesters->isEmpty())
        <x-kampus.kosong judul="Belum ada semester">
            <p>Kelas dibuka per semester, jadi buat semesternya dulu.</p>
            <x-kampus.tombol class="mt-5.25" :href="route('admin.semester.create')">Tambah semester</x-kampus.tombol>
        </x-kampus.kosong>
    @else
        <x-saringan :alamat="route('admin.kelas.index')" :filter="$filter" petunjuk="Cari mata kuliah atau kelas" :pemilih="[
            ['label' => 'Semester', 'kolom' => 'semester_id', 'pilihan' => $semesters->pluck('nama', 'id')->all()],
        ]">
            <x-kampus.taut-sakelar class="px-2 max-md:w-full max-md:justify-between" :nyala="$tanpaPj" :href="$urlTanpaPj">Belum ada PJ</x-kampus.taut-sakelar>
        </x-saringan>

        <x-kampus.belah rapat>
            <div data-segar="hasil">
                <p class="sr-only" role="status">{{ $kelasList->total() }} kelas</p>
                @forelse ($kelasList as $kelas)
                    @php($pj = $kelas->penugasanAktif?->mahasiswa)
                    <x-kampus.baris :judul="$kelas->mataKuliah->nama.', '.$kelas->nama" :keterangan="$kelas->ringkasan_jadwal" :data-buka="'kelas-'.$kelas->id" aria-haspopup="dialog">
                        <x-slot:kotak>
                            <x-kampus.kotak>
                                <b class="font-judul text-[21px] font-semibold tabular-nums">{{ $kelas->mataKuliah->sks }}</b>
                                <small class="text-kecil text-redup">SKS</small>
                            </x-kampus.kotak>
                        </x-slot:kotak>
                        @if ($pj)
                            <span class="text-redup max-md:col-start-2">PJ {{ $pj->name }}</span>
                        @else
                            <x-kampus.status class="max-md:col-start-2" nama="Belum ada PJ" />
                        @endif
                    </x-kampus.baris>
                    <x-kelas.lembar :kelas="$kelas" />
                @empty
                    @if ($disaring)
                        <x-kampus.kosong :judul="$tanpaPj && blank($filter['q'] ?? null) ? 'Semua kelas sudah punya PJ' : 'Tidak ada yang cocok'">Coba semester lain atau kurangi saringannya.</x-kampus.kosong>
                    @else
                        <x-kampus.kosong judul="Belum ada kelas">Tambahkan kelas dulu, lalu susun jadwalnya.</x-kampus.kosong>
                    @endif
                @endforelse
                <x-kampus.halaman :daftar="$kelasList" />
            </div>
            <x-slot:samping>
                <div class="contents" data-segar="ringkasan"><x-ringkasan.semester :id="$filter['semester_id'] ?? null" /></div>
            </x-slot:samping>
        </x-kampus.belah>
    @endif
@endsection
