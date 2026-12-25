@props(['nama', 'label', 'kini', 'min' => null, 'maks' => null, 'lampau' => false, 'kosong' => 'Pilih tanggal', 'tanpaLabel' => false])

@php
    $hariIni = today('Asia/Makassar')->toDateString();
    $tanggal = Illuminate\Support\Carbon::canBeCreatedFromFormat($kini, 'Y-m-d') ? Illuminate\Support\Carbon::parse($kini)->locale('id') : null;
@endphp

<div {{ $attributes->class('grid gap-2') }}>
    <span @class(['font-semibold', 'sr-only' => $tanpaLabel]) id="label-{{ $nama }}">{{ $label }}</span>
    <div>
        <input type="hidden" name="{{ $nama }}" value="{{ $tanggal?->toDateString() }}">
        <button
            type="button"
            id="{{ $nama }}"
            class="group flex min-h-13.75 w-full items-center justify-between gap-2 rounded-13 border-2 border-transparent bg-kabut pr-3.25 pl-5.25 text-left transition-colors duration-200 hover:bg-kabut-tua aria-expanded:border-biru aria-expanded:bg-white"
            data-pilih-tanggal
            data-hari-ini="{{ $hariIni }}"
            data-min="{{ $lampau ? '' : max($hariIni, $min) }}"
            @if ($lampau) data-semua-hari @endif
            data-maks="{{ $maks }}"
            aria-haspopup="dialog"
            aria-expanded="false"
            aria-labelledby="label-{{ $nama }} {{ $nama }}"
        >
            <span class="truncate" data-teks>{{ $tanggal?->translatedFormat($lampau ? 'j M Y' : 'l, j M') ?? $kosong }}</span>
            <x-kampus.ikon nama="jadwal" class="size-6 flex-none text-redup" />
        </button>
    </div>
</div>
