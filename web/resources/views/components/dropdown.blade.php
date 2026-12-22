@props([
    'id',
    'align' => 'right',
    'width' => 'w-56',
])

@php
    $alignmentClasses = match ($align) {
        'left' => 'left-0 origin-top-left',
        default => 'right-0 origin-top-right',
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative inline-block text-left']) }} data-dropdown-root>
    <div
        data-dropdown-toggle="{{ $id }}"
        aria-expanded="false"
        aria-haspopup="true"
        role="button"
        tabindex="0"
    >
        {{ $trigger }}
    </div>

    <div
        id="{{ $id }}"
        data-dropdown-menu
        class="absolute z-50 mt-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl {{ $alignmentClasses }} {{ $width }}"
    >
        {{ $slot }}
    </div>
</div>
