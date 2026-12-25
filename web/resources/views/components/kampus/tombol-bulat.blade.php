@props(['ikon', 'href' => null])

@php($tag = $href ? 'a' : 'button')

<{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif {{ $attributes->class('grid size-11 flex-none place-items-center rounded-full bg-kabut-tua transition-colors duration-200 hover:bg-kabut-pekat disabled:cursor-not-allowed disabled:opacity-40') }}>
    <x-kampus.ikon :nama="$ikon" class="size-5.25 flex-none" />
</{{ $tag }}>
