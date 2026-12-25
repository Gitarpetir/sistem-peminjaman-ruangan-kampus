@props(['ikon'])

<button type="button" {{ $attributes->class('grid size-11 flex-none place-items-center rounded-13 transition-colors duration-200 enabled:hover:bg-white/14 disabled:cursor-default disabled:opacity-30 max-xs:w-8.5') }}>
    <x-kampus.ikon :nama="$ikon" class="size-5.25" />
</button>
