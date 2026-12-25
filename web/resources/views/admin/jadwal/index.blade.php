@extends('layouts.app')

@section('title', 'Jadwal tetap')
@section('header', 'Jadwal tetap')
@section('subheader', 'Jadwal kuliah dan praktikum yang berulang setiap minggu.')

@php
    $namaHari = App\Services\TemplateExcelJadwal::HARI;
    $pemilih = [
        ['label' => 'Semester', 'kolom' => 'semester_id', 'pilihan' => $semesters->mapWithKeys(fn ($semester) => [$semester->id => $semester->nama])->all()],
        ['label' => 'Hari', 'kolom' => 'hari', 'pilihan' => ['' => 'Semua hari'] + $namaHari],
        ['label' => 'Ruangan', 'kolom' => 'ruangan_id', 'pilihan' => ['' => 'Semua ruang'] + $ruangans->pluck('nama_singkat', 'id')->all()],
    ];
    $disaring = Arr::except(array_filter($filter), 'semester_id') !== [];
    $hariIni = today('Asia/Makassar');
@endphp

@section('header-actions')
    <x-jadwal.aksi-admin />
@endsection

@section('content')
    <x-jadwal.tab-admin class="mb-5.25" tab="tetap" />

    @if ($semesters->isEmpty())
        <x-kampus.kosong judul="Belum ada semester">
            <p>Jadwal disusun per semester, jadi buat semesternya dulu.</p>
            <x-kampus.tombol class="mt-5.25" :href="route('admin.semester.create')">Tambah semester</x-kampus.tombol>
        </x-kampus.kosong>
    @else
        <x-saringan :alamat="route('admin.jadwal.index')" :filter="$filter" petunjuk="Cari mata kuliah atau kelas" :pemilih="$pemilih" />

        <x-kampus.belah rapat>
            <div data-segar="hasil">
                <p class="sr-only" role="status">{{ $jadwals->total() }} jadwal</p>
                @forelse ($jadwals as $jadwal)
                    @php($selesai = $jadwal->kelas->semester->tanggal_selesai->lt($hariIni))
                    <x-kampus.baris
                        :judul="$jadwal->mataKuliah->nama.', '.$jadwal->kelas->nama"
                        :keterangan="$jadwal->ruangan->nama_singkat.', '.$jadwal->rentang_jam"
                        :href="$selesai ? null : route('admin.jadwal.edit', $jadwal)"
                    >
                        <x-slot:kotak>
                            <x-kampus.kotak>
                                <b class="font-judul text-[17px] font-semibold tabular-nums">{{ str_replace(':', '.', substr($jadwal->jam_mulai, 0, 5)) }}</b>
                                <small class="mt-0.5 text-kecil text-redup">{{ $namaHari[$jadwal->hari] }}</small>
                            </x-kampus.kotak>
                        </x-slot:kotak>
                        <span class="inline-flex items-center gap-2 font-medium max-md:col-start-2">
                            <x-jadwal.tanda-jenis :jenis="$jadwal->jenis_kegiatan" />{{ ucfirst($jadwal->jenis_kegiatan) }}
                        </span>
                    </x-kampus.baris>
                @empty
                    <x-kampus.kosong :judul="$disaring ? 'Tidak ada yang cocok' : 'Belum ada jadwal'">{{ $disaring ? 'Coba kata lain atau kurangi saringannya.' : 'Tambahkan satu per satu, atau impor sekaligus dari Excel.' }}</x-kampus.kosong>
                @endforelse
                <x-kampus.halaman :daftar="$jadwals" />
            </div>
            <x-slot:samping>
                <div class="contents" data-segar="ringkasan"><x-ringkasan.jadwal :semester="$filter['semester_id'] ?? null" /></div>
            </x-slot:samping>
        </x-kampus.belah>
    @endif
@endsection
