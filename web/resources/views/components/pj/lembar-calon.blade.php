@props(['kelas'])

@php($milikku = $kelas->pengajuanPj->first())

<x-kampus.lembar :id="'calon-'.$kelas->id" :judul="$kelas->mataKuliah->nama">
    <x-kampus.status :nama="$milikku ? 'Menunggu' : 'Belum ada PJ'" />

    <dl class="grid gap-3.25">
        <x-kampus.butir-data label="Kelas">{{ $kelas->nama }}</x-kampus.butir-data>
        <x-kampus.butir-data label="Jadwal">{{ $kelas->ringkasan_jadwal }}</x-kampus.butir-data>
        <x-kampus.butir-data label="Semester">{{ $kelas->semester->nama }}</x-kampus.butir-data>
        @if ($kelas->pengaju_lain_count)
            <x-kampus.butir-data label="Pengaju lain">{{ $kelas->pengaju_lain_count }} mahasiswa</x-kampus.butir-data>
        @endif
    </dl>

    @if ($milikku)
        <form class="grid" method="POST" action="{{ route('mahasiswa.pj.batalkan', $milikku) }}">
            @csrf
            <x-kampus.tombol jenis="polos">Batalkan pengajuan</x-kampus.tombol>
        </form>
    @else
        <p class="text-redup">Kalau disetujui, kamu menjadi PJ kuliah dan praktikum kelas ini sampai akhir semester.</p>
        <form class="grid" method="POST" action="{{ route('mahasiswa.pj.ajukan', $kelas) }}">
            @csrf
            <x-kampus.tombol>Ajukan diri</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
