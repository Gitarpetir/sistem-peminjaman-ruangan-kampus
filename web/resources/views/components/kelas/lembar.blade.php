@props(['kelas'])

@php
    $pj = $kelas->penugasanAktif?->mahasiswa;
    $berjalan = $kelas->semester->tanggal_selesai->gte(today('Asia/Makassar'));
    $namaHari = App\Services\TemplateExcelJadwal::HARI;
@endphp

<x-kampus.lembar :id="'kelas-'.$kelas->id" :judul="$kelas->mataKuliah->nama" :label="$kelas->nama.', '.$kelas->mataKuliah->sks.' SKS'">
    <dl class="grid gap-3.25">
        <x-kampus.butir-data label="Kode">{{ $kelas->mataKuliah->kode }}</x-kampus.butir-data>
        <x-kampus.butir-data label="Semester">{{ $kelas->semester->nama }}</x-kampus.butir-data>
        <x-kampus.butir-data label="PJ">{{ $pj ? "{$pj->name} ({$pj->username})" : 'Belum ada' }}</x-kampus.butir-data>
        @if ($kelas->mataKuliah->praktikum->isNotEmpty())
            <x-kampus.butir-data label="Praktikum">{{ $kelas->mataKuliah->praktikum->pluck('nama')->implode(', ') }}</x-kampus.butir-data>
        @endif
    </dl>

    <section>
        <h3 class="mb-2 font-semibold">Jadwal</h3>
        @forelse ($kelas->jadwalTerbaru as $jadwal)
            <div class="flex min-h-13.75 items-center justify-between gap-3.25 border-b border-garis py-2">
                <span>
                    <b class="block font-semibold tabular-nums">{{ $namaHari[$jadwal->hari] }}, {{ $jadwal->rentang_jam }}</b>
                    <span class="text-redup">{{ ucfirst($jadwal->jenis_kegiatan) }} di {{ $jadwal->ruangan->nama_singkat }}</span>
                </span>
                @if ($berjalan)
                    <x-kampus.taut :href="route('admin.jadwal.edit', $jadwal)">Ubah</x-kampus.taut>
                @endif
            </div>
        @empty
            <p class="text-redup">Belum ada jadwal.</p>
        @endforelse
    </section>

    <div class="grid gap-2">
        @if ($berjalan)
            <x-kampus.tombol :href="route('admin.jadwal.create', ['kelas_id' => $kelas->id])">Tambah jadwal</x-kampus.tombol>
        @endif
        <x-kampus.tombol jenis="polos" :href="route('admin.kelas.edit', $kelas)">Ubah kelas</x-kampus.tombol>
    </div>
</x-kampus.lembar>
