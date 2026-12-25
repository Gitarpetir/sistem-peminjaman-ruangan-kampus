@props(['ikon'])

<button type="button" {{ $attributes->class('grid size-11 flex-none place-items-center rounded-full bg-kabut-tua transition-colors duration-200 hover:bg-kabut-pekat disabled:cursor-not-allowed disabled:opacity-40') }}>
    <x-kampus.ikon :nama="$ikon" class="size-5.25 flex-none" />
</button>
