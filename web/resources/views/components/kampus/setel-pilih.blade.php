@props(['label', 'panah' => false])

<button
    type="button"
    aria-expanded="false"
    {{ $attributes->class([
        'relative h-15 flex-1 rounded-13 transition-colors duration-200 hover:bg-white/14 aria-expanded:bg-white/14 max-md:h-13.75',
        'pr-8.5 pl-3.25 text-left' => $panah,
    ]) }}
>
    <small class="block text-kecil leading-[1.3] text-lavender">{{ $label }}</small>
    {{ $slot }}
    @if ($panah)
        <x-kampus.ikon nama="bawah" class="absolute top-[calc(50%-10px)] right-2 size-5.25 max-md:right-1.25" />
    @endif
</button>
