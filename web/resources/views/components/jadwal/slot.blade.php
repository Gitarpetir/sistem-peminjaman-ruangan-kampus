@props(['slotWaktu'])

@php
    ['status' => $status, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'label' => $label] = $slotWaktu;
    $kosong = $status === 'kosong';
@endphp

<li @class([
    'grid min-h-16.5 grid-cols-[112px_minmax(0,1fr)_auto] items-center gap-3.25 rounded-13 px-5.25 py-2 max-md:grid-cols-[1fr_auto] max-md:gap-y-0 max-md:px-3.25',
    match ($status) {
        'kosong' => 'bg-hijau-muda',
        'praktikum' => 'bg-praktikum text-white',
        'peminjaman' => 'bg-peminjaman',
        'diblokir' => 'bg-[#f4f2f9] text-redup',
        default => 'bg-kuliah',
    },
])>
    <span class="tabular-nums max-md:col-start-1">{{ $mulai }}–{{ $selesai }}</span>
    <span class="max-md:col-start-1">
        @if ($kosong)
            <x-kampus.tanda-ruang status="Kosong" />
        @else
            <b class="font-semibold">{{ $label }}</b>
        @endif
        @if ($status === 'perubahan_sementara')
            <span class="block text-kecil">Dipindahkan sementara</span>
        @elseif ($slotWaktu['has_pending'])
            <span class="block text-kecil">Ada pengajuan yang masih menunggu</span>
        @endif
    </span>
    <span class="max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
        @if ($kosong || $status === 'diblokir')
            {{ $slot }}
        @else
            <x-kampus.tanda-ruang status="Terisi" />
        @endif
    </span>
</li>
