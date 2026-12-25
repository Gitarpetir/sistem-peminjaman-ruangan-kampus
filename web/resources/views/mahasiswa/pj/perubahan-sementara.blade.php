@extends('layouts.app')

@section('title', 'Pindahkan pertemuan')

@php
    $jadwal = $pertemuan->jadwal;
    $semester = $jadwal->kelas->semester;
    $jam = fn (string $kolom) => old($kolom, substr($pertemuan->{$kolom}, 0, 5));
@endphp

@section('atas')
    <x-kampus.kembali :href="route('mahasiswa.pj.kelas')">Mata kuliah saya</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Pindahkan pertemuan</h1>
        <p class="mt-3.25 text-lavender">{{ $jadwal->mataKuliah->nama }}, {{ $jadwal->kelas->nama }}</p>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1">
        <form id="form-pindah" class="grid gap-8.5" method="POST" action="{{ route('mahasiswa.pj.pertemuan.simpan', $pertemuan) }}" data-isian-waktu data-pinjam="{{ route('mahasiswa.pj.pertemuan.pratinjau', $pertemuan) }}">
            @csrf
            @method('PATCH')
            <x-pj.lingkup :pertemuan="$pertemuan" kini="sekali" />

            <div class="flex items-center gap-3.25">
                <x-kampus.kotak-tanggal :tanggal="$pertemuan->tanggal" />
                <span class="leading-[1.45]">
                    <span class="text-redup">Jadwal sekarang</span>
                    <b class="block font-semibold tabular-nums">{{ $pertemuan->waktu_lengkap }} di {{ $pertemuan->ruangan->nama }}</b>
                </span>
            </div>

            <div class="grid gap-2">
                <div class="grid grid-cols-[1.618fr_1fr_1fr] gap-3.25 max-laptop:grid-cols-2">
                    <x-kampus.isian-tanggal class="max-laptop:col-span-full" nama="tanggal" label="Tanggal" :kini="old('tanggal', $pertemuan->tanggal->toDateString())" :min="$semester->tanggal_mulai->toDateString()" :maks="$semester->tanggal_selesai->toDateString()" />
                    <x-kampus.isian-jam nama="jam_mulai" label="Jam mulai" :kini="$jam('jam_mulai')" />
                    <x-kampus.isian-jam nama="jam_selesai" label="Jam selesai" :kini="$jam('jam_selesai')" :terkunci="$jadwal->jenis_kegiatan === 'kuliah'" />
                </div>
                @if ($jadwal->jenis_kegiatan === 'kuliah')
                    <small class="text-kecil text-redup">Jam selesai mengikuti {{ $jadwal->mataKuliah->sks }} SKS, 50 menit per SKS.</small>
                @endif
                @foreach (['tanggal', 'jam_mulai', 'jam_selesai', 'dialihkan'] as $kolom)
                    <x-kampus.salah :nama="$kolom" />
                @endforeach
            </div>

            <x-kampus.pilih-ruang :ruangans="$ruangans" :kini="old('ruangan_id', $pertemuan->ruangan_id)" />

            <div class="grid gap-2">
                <x-kampus.uraian nama="alasan" label="Alasan" placeholder="Contoh: dosen berhalangan hadir" required maxlength="1000" data-tanpa-periksa>{{ old('alasan') }}</x-kampus.uraian>
                <x-kampus.salah nama="alasan" />
                <small class="text-kecil text-redup">Hanya PJ kelas ini dan Admin Prodi yang bisa membacanya.</small>
            </div>

            <div class="grid justify-items-start gap-2">
                <p class="font-medium text-merah empty:hidden" data-halangan></p>
                <x-kampus.tombol class="max-md:w-full">Pindahkan pertemuan</x-kampus.tombol>
                <small class="text-kecil text-redup">Hanya pertemuan ini yang berubah. Minggu lainnya tetap.</small>
            </div>
        </form>

        <x-kampus.pratinjau-pintu petunjuk="Pilih ruangan tujuannya." />
    </div>
@endsection

@push('modals')
    <x-kampus.lembar id="lembar-alihkan" judul="Pakai ruangan yang sedang dipinjam?">
        <p>Peminjamannya akan dibatalkan untuk keperluan kelas ini, dan peminjamnya langsung diberi tahu.</p>
        <div class="grid gap-2">
            <x-kampus.tombol form="form-pindah" name="dialihkan" value="" data-konfirmasi>Konfirmasi perubahan</x-kampus.tombol>
            <x-kampus.tombol type="button" jenis="polos" data-tutup>Kembali</x-kampus.tombol>
        </div>
    </x-kampus.lembar>
@endpush
