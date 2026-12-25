@extends('layouts.app')

@section('title', $semester ? 'Ubah semester' : 'Tambah semester')

@php
    $tahunIni = (int) today('Asia/Makassar')->year;
    $tahunDipilih = old('tahun_akademik', $semester?->tahun_akademik ?? $tahunIni.'/'.($tahunIni + 1));
    $daftarTahun = collect(range($tahunIni - 1, $tahunIni + 3))
        ->map(fn (int $tahun) => $tahun.'/'.($tahun + 1))
        ->push($tahunDipilih)
        ->unique()
        ->sort();
    $bentrok = collect(session('bentrok'));
@endphp

@section('atas')
    <x-kampus.kembali :href="route('admin.semester.index')">Semua semester</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $semester ? 'Ubah semester' : 'Tambah semester' }}</h1>
        <p class="mt-3.25 text-lavender">{{ $semester ? 'Jika tanggalnya berubah, jadwal semester ini ikut disesuaikan.' : 'Jadwal kuliah berjalan dari tanggal mulai sampai tanggal selesai.' }}</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah :class="session('error') ? 'mt-8.5' : ''">
        <form class="grid gap-5.25" method="POST" action="{{ $semester ? route('admin.semester.update', $semester) : route('admin.semester.store') }}">
            @csrf
            @if ($semester)
                @method('PUT')
            @endif

            <x-kampus.pilih-satu nama="jenis" label="Semester" :pilihan="['ganjil' => 'Ganjil', 'genap' => 'Genap']" :kini="$semester?->jenis ?? 'ganjil'" />

            <div class="grid gap-2">
                <span class="font-semibold">Tahun akademik</span>
                <x-kampus.pemilih label="Tahun akademik" nama="tahun_akademik" :kini="$tahunDipilih" :pilihan="$daftarTahun->map(fn ($tahun) => ['nilai' => $tahun, 'teks' => $tahun])->values()->all()" />
                <x-kampus.salah nama="tahun_akademik" />
            </div>

            <div class="grid grid-cols-2 gap-3.25 max-xs:grid-cols-1">
                @foreach (['tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai'] as $kolom => $label)
                    <div class="grid content-start gap-2">
                        <x-kampus.isian-tanggal :nama="$kolom" :label="$label" :kini="old($kolom, $semester?->$kolom?->toDateString())" lampau />
                        <x-kampus.salah :nama="$kolom" />
                    </div>
                @endforeach
            </div>

            @unless ($semester)
                <div class="grid gap-3.25">
                    <x-kampus.centang class="peer" name="aktifkan" value="1" :checked="(bool) old('aktifkan')">Langsung aktifkan semester ini</x-kampus.centang>
                    <x-semester.dampak :aktif="$semesterAktif" :dampak="$dampakAktif" class="in-[form:not(:has([name=aktifkan]:checked))]:hidden" />
                </div>
            @endunless

            <x-kampus.tombol class="justify-self-start max-md:w-full">{{ $semester ? 'Simpan perubahan' : 'Simpan semester' }}</x-kampus.tombol>
        </form>

        <x-slot:samping>
            @if ($bentrok->isNotEmpty())
                <aside class="rounded-34 bg-kabut p-8.5 max-lg:-order-1 max-md:p-5.25">
                    <x-jadwal.daftar-bentrok :bentrok="$bentrok" :maksimal="10" />
                </aside>
            @else
                <x-kampus.panel class="max-md:hidden" judul="Lama semester">
                    <x-slot:kepala>
                        <p class="mt-3.25 font-judul text-bagian leading-[1.2] font-semibold text-kuning tabular-nums" data-lama-semester>Pilih tanggal</p>
                    </x-slot:kepala>
                    <x-kampus.langkah judul="Urutan menyiapkan semester" :daftar="[
                        'Simpan semesternya.',
                        'Buka kelas dan paralelnya.',
                        'Susun jadwal, atau impor dari Excel.',
                    ]" />
                </x-kampus.panel>
            @endif
        </x-slot:samping>
    </x-kampus.belah>
@endsection
