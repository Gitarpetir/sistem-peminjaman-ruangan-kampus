@props(['label', 'untuk', 'petunjuk' => null])

<div {{ $attributes->class('grid gap-2') }}>
    <label class="font-semibold" for="{{ $untuk }}">{{ $label }}</label>
    {{ $slot }}
    @if ($petunjuk)
        <small class="text-kecil text-redup">{{ $petunjuk }}</small>
    @endif
</div>
