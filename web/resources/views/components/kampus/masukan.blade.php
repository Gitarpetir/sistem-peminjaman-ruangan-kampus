@props(['nama'])

<input
    id="{{ $nama }}"
    name="{{ $nama }}"
    @error($nama) aria-invalid="true" @enderror
    {{ $attributes->class([
        'min-h-13.75 w-full rounded-13 border-2 border-transparent bg-kabut px-5.25 transition-colors duration-200',
        'hover:bg-kabut-tua read-only:bg-[#f7f6fa] read-only:text-redup focus:border-biru focus:bg-white focus:outline-0',
    ]) }}
>
