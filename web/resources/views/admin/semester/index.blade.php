@extends('layouts.app')

@section('title', 'Semester')
@section('header', 'Semester')
@section('subheader', $semesterAktif ? "Sekarang {$semesterAktif->nama}" : 'Belum ada semester yang aktif')

@section('header-actions')
    <x-kampus.tombol jenis="kuning" :href="route('admin.semester.create')">Tambah semester</x-kampus.tombol>
@endsection

@section('content')
    <x-kelas.tab class="mb-5.25" tab="semester" />

    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <x-kampus.belah rapat>
        @forelse ($semesters as $semester)
            <x-kampus.baris :judul="$semester->nama" :keterangan="$semester->rentang" :data-buka="'semester-'.$semester->id" aria-haspopup="dialog">
                <x-slot:kotak>
                    <x-kampus.kotak>
                        <b class="font-judul text-[21px] font-semibold tabular-nums">{{ $semester->kelas_count }}</b>
                        <small class="text-kecil text-redup">kelas</small>
                    </x-kampus.kotak>
                </x-slot:kotak>
                <x-kampus.status class="max-md:col-start-2" :nama="$semester->status" />
            </x-kampus.baris>

            <x-kampus.lembar :id="'semester-'.$semester->id" :judul="$semester->nama" label="Semester">
                <dl class="grid gap-3.25">
                    <x-kampus.butir-data label="Status">{{ $semester->status }}</x-kampus.butir-data>
                    <x-kampus.butir-data label="Tanggal">{{ $semester->rentang }}</x-kampus.butir-data>
                    <x-kampus.butir-data label="Kelas">{{ $semester->kelas_count }} kelas</x-kampus.butir-data>
                </dl>
                @unless ($semester->aktif)
                    <form class="grid gap-3.25" method="POST" action="{{ route('admin.semester.aktifkan', $semester) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="semester_aktif_id" value="{{ $semesterAktif?->id }}">
                        <x-semester.dampak :aktif="$semesterAktif" :dampak="$dampakAktif" />
                        <x-kampus.tombol>Aktifkan semester</x-kampus.tombol>
                    </form>
                @endunless
                <div class="grid gap-2">
                    <x-kampus.tombol jenis="polos" :href="route('admin.semester.edit', $semester)">Ubah semester</x-kampus.tombol>
                    <x-kampus.tombol jenis="polos" :href="route('admin.kelas.index', ['semester_id' => $semester->id])">Lihat kelas</x-kampus.tombol>
                </div>
            </x-kampus.lembar>
        @empty
            <x-kampus.kosong judul="Belum ada semester">Tambahkan semester pertama untuk mulai membuka kelas.</x-kampus.kosong>
        @endforelse
        <x-kampus.halaman :daftar="$semesters" />
        <x-slot:samping>
            <x-ringkasan.semester />
        </x-slot:samping>
    </x-kampus.belah>
@endsection
