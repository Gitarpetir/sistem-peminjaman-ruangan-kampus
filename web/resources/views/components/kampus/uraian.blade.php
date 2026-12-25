@props(['nama', 'label'])

<div class="grid gap-2">
    <label class="font-semibold" for="{{ $attributes->get('id', $nama) }}">{{ $label }}</label>
    <textarea
        id="{{ $attributes->get('id', $nama) }}"
        name="{{ $nama }}"
        {{ $attributes->except('id')->class('min-h-22.25 w-full rounded-13 border-2 border-transparent bg-kabut px-5.25 py-3.25 transition-colors duration-200 field-sizing-content hover:bg-kabut-tua focus:border-biru focus:bg-white focus:outline-0') }}
    >{{ $slot }}</textarea>
</div>
