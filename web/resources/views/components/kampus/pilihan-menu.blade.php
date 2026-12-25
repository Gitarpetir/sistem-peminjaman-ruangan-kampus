@props(['ikon', 'href' => null, 'aktif' => false])

@php($tag = $href ? 'a' : 'button')

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    @if ($aktif) aria-current="page" @endif
    {{ $attributes->class('group grid w-full grid-cols-[55px_minmax(0,1fr)_21px] items-center gap-3.25 rounded-21 bg-kabut p-2 pr-5.25 text-left font-semibold text-tinta transition-colors duration-200 hover:bg-kabut-tua aria-[current=page]:bg-kabut-pekat') }}
>
    <span class="grid size-13.75 place-items-center rounded-13 bg-white text-biru"><x-kampus.ikon :nama="$ikon" class="size-6.5" /></span>
    <span>{{ $slot }}</span>
    <x-kampus.ikon nama="kanan" class="size-5.25 text-redup transition-transform duration-200 group-hover:translate-x-0.5" />
</{{ $tag }}>
