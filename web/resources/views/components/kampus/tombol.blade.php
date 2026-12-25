@props(['jenis' => 'utama', 'href' => null])

@php
    $tag = $href ? 'a' : 'button';
    $warna = match ($jenis) {
        'kuning' => 'bg-tombol-kuning text-tinta hover:bg-kuning-cerah',
        'polos' => 'bg-kabut text-biru-tua hover:bg-kabut-tua',
        'terang' => 'bg-white/12 text-white hover:bg-white/20',
        'gelap' => 'bg-tinta text-white hover:bg-biru-tua',
        default => 'bg-tombol text-white hover:bg-biru-tua',
    };
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'inline-flex min-h-13.75 items-center justify-center gap-2 rounded-full px-5.25 font-semibold whitespace-nowrap transition duration-200',
    'hover:-translate-y-0.5 hover:bg-none active:translate-y-0 active:scale-97',
    'disabled:translate-y-0 disabled:cursor-not-allowed disabled:bg-[#e6e3ee] disabled:bg-none disabled:text-[#787389] data-sibuk:cursor-progress data-sibuk:bg-tombol data-sibuk:text-white',
    $warna,
]) }}>{{ $slot }}</{{ $tag }}>
