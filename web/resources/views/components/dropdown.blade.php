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
        aria-controls="{{ $id }}"
        aria-expanded="false"
        aria-haspopup="menu"
        role="button"
        tabindex="0"
        class="inline-flex rounded-lg focus:outline-none focus:ring-2 focus:ring-[#275dad] focus:ring-offset-1"
    >
        {{ $trigger }}
    </div>

    <div
        id="{{ $id }}"
        data-dropdown-menu
        role="menu"
        class="absolute z-50 mt-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl {{ $alignmentClasses }} {{ $width }}"
    >
        {{ $slot }}
    </div>
</div>
