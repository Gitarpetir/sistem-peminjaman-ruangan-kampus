@props(['nama'])

@php
    $warna = match (Str::lower($nama)) {
        'menunggu', 'belum aktivasi' => 'before:bg-kuning before:ring-4 before:ring-kuning-muda',
        'disetujui', 'aktif', 'berlangsung', 'sudah dibalas' => 'before:bg-hijau',
        'ditolak', 'dialihkan' => 'before:bg-merah',
        default => 'before:bg-[#9f99b5]',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2 font-semibold whitespace-nowrap before:size-2.5 before:rounded-full', $warna]) }}>{{ Str::ucfirst($nama) }}</span>
