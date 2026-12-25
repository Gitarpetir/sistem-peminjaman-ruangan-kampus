@props(['pengajuan', 'terbuka' => false])

@php
    $waktu = fn ($nilai) => $nilai?->locale('id')->translatedFormat('j F Y, H.i');
    $penugasan = $pengajuan->penugasan;
    $rincian = array_filter([
        'Kelas' => $pengajuan->kelas->nama,
        'Jadwal' => $pengajuan->kelas->ringkasan_jadwal,
        'Semester' => $pengajuan->kelas->semester->nama,
        'Diajukan' => $waktu($pengajuan->created_at),
        'Diputuskan' => $waktu($pengajuan->diputuskan_pada),
        'Alasan' => $pengajuan->alasan,
        'Tugas berakhir' => $waktu($penugasan?->berakhir_pada),
    ]);
@endphp

<x-kampus.lembar :id="'pengajuan-'.$pengajuan->id" :judul="$pengajuan->kelas->mataKuliah->nama" :data-terbuka="$terbuka">
    <x-kampus.status :nama="$pengajuan->status" />

    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($pengajuan->status === 'menunggu')
        <form class="grid" method="POST" action="{{ route('mahasiswa.pj.batalkan', $pengajuan) }}">
            @csrf
            <x-kampus.tombol jenis="polos">Batalkan pengajuan</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
