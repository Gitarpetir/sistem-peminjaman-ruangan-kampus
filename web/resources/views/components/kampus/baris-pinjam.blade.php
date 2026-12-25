@props(['pinjam', 'tautan' => null])

@php
    $jam = fn ($waktu) => str_replace(':', '.', substr($waktu, 0, 5));
    $tag = $tautan ? 'a' : 'div';
@endphp

<{{ $tag }} class="baris" @if ($tautan) href="{{ $tautan }}" @endif>
    <x-kampus.kotak-tanggal :tanggal="$pinjam->tanggal" />
    <span>
        <b>{{ $pinjam->keperluan }}</b>
        <span class="redup angka">{{ $pinjam->ruangan->nama }}, {{ $jam($pinjam->jam_mulai) }}–{{ $jam($pinjam->jam_selesai) }}</span>
    </span>
    <x-kampus.status :nama="$pinjam->status" />
</{{ $tag }}>
