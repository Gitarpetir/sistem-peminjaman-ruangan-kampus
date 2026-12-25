@extends('layouts.app')

@section('title', 'Mata kuliah saya')
@section('header', 'Mata kuliah saya')
@section('subheader', 'Pilih pertemuan untuk melihat atau memindahkannya.')

@section('header-actions')
    <x-kampus.tombol jenis="terang" :href="route('mahasiswa.pj.pengajuan')">Ajukan diri di kelas lain</x-kampus.tombol>
@endsection

@section('content')
    <div class="grid gap-13.75">
        @foreach ($daftar as ['penugasan' => $penugasan, 'kelas' => $kelas, 'pertemuan' => $pertemuan])
            <section>
                <div class="flex flex-wrap items-center justify-between gap-x-8.5 gap-y-1.25">
                    <h2>{{ $kelas->mataKuliah->nama }}, {{ $kelas->nama }}</h2>
                    <button type="button" class="min-h-11 font-semibold text-biru underline-offset-5 hover:underline" data-buka="berhenti-{{ $penugasan->id }}" aria-haspopup="dialog">Berhenti sebagai PJ</button>
                </div>

                @if ($pertemuan->isEmpty())
                    <p class="mt-3.25 text-redup">Belum ada pertemuan mendatang. Admin Prodi yang menyusun jadwalnya.</p>
                @else
                    <div class="mt-5.25 grid grid-cols-4 gap-3.25 max-laptop:grid-cols-2 max-md:-mx-tepi max-md:snap-x max-md:snap-mandatory max-md:auto-cols-52 max-md:grid-flow-col max-md:grid-cols-none max-md:overflow-x-auto max-md:px-tepi max-md:py-2 max-md:[scrollbar-width:none]">
                        @foreach ($pertemuan as $kegiatan)
                            <x-pj.pertemuan :kegiatan="$kegiatan" :pertama="$loop->first" />
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        @if ($usulan->isNotEmpty())
            <section>
                <h2 class="mb-3.25">Usulan jadwal tetap</h2>
                @foreach ($usulan as $butir)
                    <x-permanen.baris :usulan="$butir" />
                @endforeach
            </section>
        @endif

        <x-kampus.tombol jenis="polos" class="justify-self-start max-md:w-full" :href="route('mahasiswa.jadwal.index', ['view' => 'bulanan', 'mata_kuliah_saya' => 1])">Lihat semua pertemuan</x-kampus.tombol>
    </div>
@endsection

@push('modals')
    <x-jadwal.lembar-kegiatan />

    @foreach ($usulan as $butir)
        <x-permanen.lembar :usulan="$butir" :terbuka="$butir->id === request()->integer('buka')" />
    @endforeach

    @foreach ($daftar as ['penugasan' => $penugasan, 'kelas' => $kelas])
        <x-kampus.lembar :id="'berhenti-'.$penugasan->id" judul="Berhenti sebagai PJ?">
            <p>Kamu tidak bisa lagi mengatur jadwal <b class="font-semibold">{{ $kelas->mataKuliah->nama }}, {{ $kelas->nama }}</b>. Kelas ini langsung terbuka untuk PJ baru.</p>
            <form class="grid gap-2" method="POST" action="{{ route('mahasiswa.pj.mundur', $penugasan) }}">
                @csrf
                <input type="hidden" name="konfirmasi" value="1">
                <x-kampus.tombol jenis="gelap">Ya, berhenti</x-kampus.tombol>
                <x-kampus.tombol type="button" jenis="polos" data-tutup>Tidak jadi</x-kampus.tombol>
            </form>
        </x-kampus.lembar>
    @endforeach
@endpush
