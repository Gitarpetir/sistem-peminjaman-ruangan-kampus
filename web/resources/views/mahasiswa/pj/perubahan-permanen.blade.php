@extends('layouts.app')

@section('title', 'Ubah jadwal tetap')

@php
    $jadwal = $pertemuan->jadwal;
    $semester = $jadwal->kelas->semester;
    $kuliah = $jadwal->jenis_kegiatan === 'kuliah';
    $jam = fn (string $kolom) => old($kolom, substr($jadwal->{$kolom}, 0, 5));
    $mulai = max($pertemuan->tanggal->toDateString(), today('Asia/Makassar')->toDateString());
    $pilihanHari = collect(App\Services\TemplateExcelJadwal::HARI)
        ->map(fn (string $nama, int $hari) => ['nilai' => $hari, 'teks' => $nama, 'keterangan' => $hari === 6 ? 'Hanya lab' : null])
        ->values()
        ->all();
@endphp

@section('atas')
    <x-kampus.kembali :href="route('mahasiswa.pj.kelas')">Mata kuliah saya</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Ubah jadwal tetap</h1>
        <p class="mt-3.25 text-lavender">{{ $jadwal->mataKuliah->nama }}, {{ $jadwal->kelas->nama }}</p>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1">
        <form class="grid gap-8.5" method="POST" action="{{ route('mahasiswa.pj.pertemuan.permanen.simpan', $pertemuan) }}" data-isian-waktu data-pinjam="{{ route('mahasiswa.pj.pertemuan.permanen.pratinjau', $pertemuan) }}">
            @csrf
            <x-pj.lingkup :pertemuan="$pertemuan" kini="seterusnya" />

            <dl class="grid grid-cols-2 gap-3.25 max-laptop:grid-cols-1">
                <x-kampus.butir-data label="Jadwal sekarang">{{ $jadwal->waktu_rutin }}</x-kampus.butir-data>
                <x-kampus.butir-data label="Diajukan oleh">{{ auth()->user()->name }}, {{ auth()->user()->username }}</x-kampus.butir-data>
            </dl>

            <div class="grid gap-2">
                <div class="grid grid-cols-[1.618fr_1fr_1fr] gap-3.25 max-laptop:grid-cols-2">
                    <div class="grid content-start gap-2 max-laptop:col-span-full">
                        <span class="font-semibold">Hari</span>
                        <x-kampus.pemilih label="Hari" nama="hari" :pilihan="$pilihanHari" :kini="old('hari', $jadwal->hari)" />
                    </div>
                    <x-kampus.isian-jam nama="jam_mulai" label="Jam mulai" :kini="$jam('jam_mulai')" />
                    <x-kampus.isian-jam nama="jam_selesai" label="Jam selesai" :kini="$jam('jam_selesai')" :terkunci="$kuliah" />
                </div>
                @if ($kuliah)
                    <small class="text-kecil text-redup">Jam selesai mengikuti {{ $jadwal->mataKuliah->sks }} SKS, 50 menit per SKS.</small>
                @endif
                @foreach (['hari', 'jam_mulai', 'jam_selesai'] as $kolom)
                    <x-kampus.salah :nama="$kolom" />
                @endforeach
            </div>

            <x-kampus.pilih-ruang :ruangans="$ruangans" :kini="old('ruangan_id', $jadwal->ruangan_id)" />

            <div class="grid gap-2">
                <x-kampus.isian-tanggal nama="tanggal_efektif" label="Mulai berlaku" :kini="old('tanggal_efektif', $mulai)" :min="$semester->tanggal_mulai->toDateString()" :maks="$semester->tanggal_selesai->toDateString()" />
                <x-kampus.salah nama="tanggal_efektif" />
                <small class="text-kecil text-redup">Berlaku sampai {{ $semester->tanggal_selesai->locale('id')->translatedFormat('j F Y') }}. Pertemuan yang sudah kamu pindahkan sendiri tidak ikut berubah.</small>
            </div>

            <div class="grid gap-2">
                <x-kampus.uraian nama="alasan" label="Alasan" placeholder="Contoh: jadwal dosen berubah" required maxlength="1000" data-tanpa-periksa>{{ old('alasan') }}</x-kampus.uraian>
                <x-kampus.salah nama="alasan" />
            </div>

            <div class="grid justify-items-start gap-2">
                <p class="font-medium text-merah empty:hidden" data-halangan></p>
                <x-kampus.tombol class="max-md:w-full">Kirim ke admin</x-kampus.tombol>
                <small class="text-kecil text-redup">Jadwal lama tetap berlaku sampai Admin Prodi menyetujui.</small>
            </div>
        </form>

        <x-kampus.pratinjau-pintu petunjuk="Pilih ruangan barunya." />
    </div>
@endsection
