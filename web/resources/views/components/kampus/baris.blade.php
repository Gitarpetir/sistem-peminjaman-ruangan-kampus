@props(['judul', 'keterangan', 'href' => null])

@php
    $tombol = ! $href && $attributes->has('data-buka');
    $tag = $href ? 'a' : ($tombol ? 'button' : 'div');
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @elseif ($tombol) type="button" @endif
    {{ $attributes->class([
        'group -mx-3.25 grid w-[calc(100%+26px)] grid-cols-[62px_minmax(0,1fr)_auto] items-center gap-5.25 rounded-21 p-3.25 text-left transition-colors duration-200',
        'max-md:grid-cols-[56px_minmax(0,1fr)] max-md:gap-x-3.25 max-md:gap-y-1.25',
        'hover:bg-kabut' => $href || $tombol,
    ]) }}
>
    {{ $kotak }}
    <span>
        <b class="block leading-[1.35] font-semibold">{{ $judul }}</b>
        <span class="text-redup tabular-nums">{{ $keterangan }}</span>
    </span>
    {{ $slot }}
</{{ $tag }}>
