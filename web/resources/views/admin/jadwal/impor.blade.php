@extends('layouts.app')

@section('title', 'Impor jadwal')

@php($semesterDipilih = old('semester_id', $semesters->first()?->id))

@section('atas')
    <x-kampus.kembali :href="route('admin.jadwal.index')">Jadwal tetap</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Impor jadwal</h1>
        <p class="mt-3.25 text-lavender">Tambahkan banyak jadwal sekaligus dari Excel.</p>
    </div>
@endsection

@section('content')
    @if ($semesters->isEmpty())
        <x-kampus.kosong judul="Belum ada semester yang berjalan">
            <p>Buat semesternya dulu, lalu tambahkan kelasnya.</p>
            <x-kampus.tombol class="mt-5.25" :href="route('admin.semester.create')">Tambah semester</x-kampus.tombol>
        </x-kampus.kosong>
    @else
        <x-kampus.salah-impor class="mb-13.75" />

        <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1">
            <form class="grid gap-5.25" method="POST" action="{{ route('admin.jadwal.impor.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="grid gap-2">
                    <span class="font-semibold">Semester tujuan</span>
                    <x-kampus.pemilih label="Semester tujuan" nama="semester_id" :pilihan="$semesters->map(fn ($semester) => ['nilai' => $semester->id, 'teks' => $semester->nama, 'keterangan' => $semester->aktif ? 'Aktif' : null])->all()" :kini="$semesterDipilih" />
                    <x-kampus.salah nama="semester_id" />
                </div>
                <x-kampus.unggah judul="Pilih berkas jadwal" />
                <x-kampus.salah nama="file" />
                <x-kampus.tombol class="justify-self-start max-md:w-full">Impor jadwal</x-kampus.tombol>
            </form>

            <x-kampus.panel class="max-md:static!" judul="Pakai template ini" pintu>
                <x-kampus.langkah judul="Caranya" :daftar="[
                    'Unduh templatenya. Kode mata kuliah, kelas, dan ruangan sudah ada di dalam.',
                    'Isi satu baris untuk satu jadwal mingguan, paling banyak '.$maksimalBaris.' baris.',
                    'Unggah berkasnya. Kalau satu baris salah atau bentrok, tidak ada yang disimpan.',
                ]" />
                <x-kampus.tombol jenis="kuning" class="justify-self-start" :href="route('admin.jadwal.template', ['semester_id' => $semesterDipilih])" data-ikut="semester_id">Unduh template</x-kampus.tombol>
            </x-kampus.panel>
        </div>
    @endif
@endsection
