@props(['pinjam', 'terbuka' => false])

@php
    $id = 'pinjam-'.$pinjam->id;
    $waktu = fn ($nilai) => $nilai?->locale('id')->translatedFormat('j F Y, H.i');
    $pembatal = $pinjam->dibatalkan_oleh ? ($pinjam->dibatalkan_oleh === $pinjam->pemohon_id ? 'Kamu' : 'Admin Prodi') : null;
    $rincian = array_filter([
        'Waktu' => $pinjam->tanggal->locale('id')->translatedFormat('l, j F Y').', '.$pinjam->rentang_jam.' WITA',
        'Ruangan' => $pinjam->ruangan->nama,
        'Diajukan' => $waktu($pinjam->created_at),
        'Diputuskan' => $waktu($pinjam->diputuskan_pada),
        'Dibatalkan oleh' => $pembatal ? $pembatal.', '.$waktu($pinjam->dibatalkan_pada) : null,
        'Alasan' => $pinjam->alasan_keputusan,
        'Surat Ketua Program Studi' => $pinjam->bersurat ? 'Sudah diperiksa' : null,
    ]);
    $keterangan = match (true) {
        $pinjam->status === 'menunggu' && $pinjam->sudah_berakhir => 'Waktunya sudah lewat sebelum Admin Prodi memutuskan.',
        $pinjam->status === 'menunggu' => 'Ruangan belum dipesan sampai Admin Prodi menyetujui.',
        $pinjam->status === 'dialihkan' => 'Ruangan dipakai untuk perkuliahan pada jam ini. Pilih ruangan atau waktu lain kalau masih perlu.',
        default => null,
    };
@endphp

<x-kampus.lembar :id="$id" :judul="$pinjam->keperluan" class="[&_h2]:wrap-anywhere" :data-terbuka="$terbuka">
    <x-kampus.status :nama="$pinjam->status_kini" />

    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($keterangan)
        <p class="text-redup">{{ $keterangan }}</p>
    @endif

    @if ($pinjam->bisa_dibatalkan)
        <x-kampus.tombol type="button" jenis="polos" :data-buka="'batal-'.$id">Batalkan peminjaman</x-kampus.tombol>
    @endif
</x-kampus.lembar>

@if ($pinjam->bisa_dibatalkan)
    <x-kampus.lembar :id="'batal-'.$id" judul="Batalkan peminjaman ini?">
        <p>{{ $pinjam->ruangan->nama }}, {{ $pinjam->waktu_lengkap }}. {{ $pinjam->status === 'disetujui' ? 'Ruangannya langsung bisa dipakai orang lain.' : 'Admin Prodi tidak akan memprosesnya lagi.' }}</p>
        <form class="grid gap-2" method="POST" action="{{ route('mahasiswa.peminjaman.batalkan', $pinjam) }}">
            @csrf
            @method('PATCH')
            <x-kampus.tombol jenis="gelap">Ya, batalkan</x-kampus.tombol>
            <x-kampus.tombol type="button" jenis="polos" :data-buka="$id">Kembali</x-kampus.tombol>
        </form>
    </x-kampus.lembar>
@endif
