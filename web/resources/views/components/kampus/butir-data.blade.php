@props(['label'])

<div>
    <dt class="text-kecil text-redup in-[.bg-langit]:text-lavender">{{ $label }}</dt>
    <dd {{ $attributes->class('font-medium') }}>{{ $slot }}</dd>
</div>
