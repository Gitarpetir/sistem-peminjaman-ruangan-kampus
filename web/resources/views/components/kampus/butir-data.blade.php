@props(['label'])

<div>
    <dt class="text-kecil text-redup">{{ $label }}</dt>
    <dd {{ $attributes->class('font-medium') }}>{{ $slot }}</dd>
</div>
