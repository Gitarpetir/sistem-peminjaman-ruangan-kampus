@props(['pesan', 'admin' => false, 'terbuka' => false])

@php
    $waktu = fn ($nilai) => $nilai?->locale('id')->translatedFormat('j F Y, H.i');
    $kelas = $pesan->penugasan?->kelas;
    $pj = $admin ? $pesan->penugasan?->mahasiswa : null;
    $rincian = array_filter([
        'Dari' => $admin ? "{$pesan->pelapor->name}, {$pesan->pelapor->username}" : null,
        'Kelas' => $kelas ? "{$kelas->mataKuliah->nama}, {$kelas->nama}" : null,
        'PJ yang dilaporkan' => $pj ? "{$pj->name}, {$pj->username}" : null,
        'Dikirim' => $waktu($pesan->created_at),
        'Pesan' => $pesan->pesan,
        'Dibalas' => $pesan->ditangani_pada ? implode(', ', array_filter([$admin ? $pesan->penangan?->name : null, $waktu($pesan->ditangani_pada)])) : null,
        'Balasan admin' => $pesan->balasan,
    ]);
@endphp

<x-kampus.lembar :id="'pesan-'.$pesan->id" :judul="$pesan->nama_topik" label="Pesan ke admin" :data-terbuka="$terbuka">
    <x-kampus.status :nama="$pesan->nama_status" />

    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere whitespace-pre-line">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($admin && $pesan->status === 'baru')
        @if ($pj && $pesan->penugasan->aktif)
            <x-kampus.tombol jenis="polos" :href="route('admin.pj.aktif', ['q' => $pj->username])">Periksa PJ kelas ini</x-kampus.tombol>
        @endif
        <form class="grid gap-3.25 border-t border-garis pt-5.25" method="POST" action="{{ route('admin.kontak-admin.balas', $pesan) }}">
            @csrf
            @method('PATCH')
            <x-kampus.uraian nama="balasan" label="Balasan" :id="'balasan-'.$pesan->id" placeholder="Contoh: sudah kami perbaiki" required maxlength="2000" />
            <x-kampus.tombol>Kirim balasan</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
