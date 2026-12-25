@extends('layouts.app')

@section('title', 'Pengajuan PJ')
@section('header', 'Pengajuan')
@section('subheader', 'Peminjaman, perubahan jadwal, PJ, dan pesan mahasiswa.')

@php
    $tampilan = collect(['pengajuan' => 'Calon PJ', 'aktif' => 'PJ aktif', 'riwayat' => 'Riwayat PJ'])
        ->map(fn (string $teks, string $kunci) => ['nilai' => route("admin.pj.{$kunci}"), 'teks' => $teks])
        ->values()
        ->all();
    $namaSemester = fn ($butir) => ucfirst($butir->jenis).' '.$butir->tahun_akademik;
    $pemilih = array_filter([
        $tab === 'pengajuan' ? ['label' => 'Status', 'kolom' => 'status', 'pilihan' => [
            '' => 'Semua status', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan',
        ]] : null,
        $tab === 'aktif' ? null : ['label' => 'Semester', 'kolom' => 'semester_id', 'pilihan' => ['' => 'Semua semester'] + $semester->map($namaSemester)->all()],
    ]);
@endphp

@section('content')
    @if ($peringatan)
        <x-kampus.pesan jenis="awas" class="mb-5.25" role="alert">{{ $peringatan }}</x-kampus.pesan>
    @endif
    @if ($errors->any())
        <x-kampus.pesan jenis="buruk" class="mb-5.25" role="alert">{{ $errors->first() }}</x-kampus.pesan>
    @endif

    <div class="mb-5.25 flex flex-wrap items-center justify-between gap-3.25">
        <x-pengajuan.tab kini="pj" />
        <x-kampus.pemilih class="w-52 max-md:w-full" label="Tampilkan" :pilihan="$tampilan" :kini="route('admin.pj.'.$tab)" />
    </div>

    @if ($hasil)
        <x-saringan :alamat="route('admin.pj.'.$tab)" :filter="$filter" :petunjuk="$tab === 'riwayat' ? 'Cari nama atau NIM' : 'Cari nama, NIM, atau mata kuliah'" :pemilih="$pemilih" />

        <x-kampus.belah rapat>
            <div data-segar="hasil">
                <p class="sr-only" role="status">{{ $hasil->total() }} hasil</p>
                @forelse ($hasil as $item)
                    @if ($tab === 'riwayat')
                        @include('admin.pj.catatan')
                    @else
                        <x-kampus.baris :judul="$item->nama" :keterangan="$item->mata_kuliah.', '.$item->kelas" :data-buka="($tab === 'aktif' ? 'tugas-' : 'pengajuan-').$item->id" aria-haspopup="dialog">
                            <x-slot:kotak>
                                <x-kampus.kotak-inisial :nama="$item->nama" />
                            </x-slot:kotak>
                            <x-kampus.status class="max-md:col-start-2" :nama="$item->status ?? 'aktif'" />
                        </x-kampus.baris>
                        <x-pj.lembar :item="$item" :aktif="$tab === 'aktif'" :terkunci="(bool) $peringatan" />
                    @endif
                @empty
                    <x-kampus.kosong judul="Tidak ada yang cocok">{{ $filter ? 'Coba kata lain atau kurangi saringannya.' : 'Data baru akan muncul di sini.' }}</x-kampus.kosong>
                @endforelse
                <x-kampus.halaman :daftar="$hasil" />
            </div>
            <x-slot:samping>
                <x-ringkasan.pengajuan />
            </x-slot:samping>
        </x-kampus.belah>
    @endif
@endsection
