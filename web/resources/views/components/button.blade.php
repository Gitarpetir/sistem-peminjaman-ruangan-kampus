@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'fullWidth' => false,
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border border-slate-300 bg-white text-slate-700 shadow-xs hover:bg-slate-50 focus:ring-[#275dad]',
        'danger' => 'bg-rose-600 text-white shadow-xs hover:bg-rose-700 focus:ring-rose-500',
        'warning' => 'bg-amber-600 text-white shadow-xs hover:bg-amber-700 focus:ring-amber-500',
        'success' => 'bg-emerald-600 text-white shadow-xs hover:bg-emerald-700 focus:ring-emerald-500',
        'ghost' => 'bg-transparent text-slate-600 hover:bg-slate-100 hover:text-[#14274e] focus:ring-[#275dad]',
        default => 'bg-[#14274e] text-white shadow-xs hover:bg-[#1d3669] focus:ring-[#275dad]',
    };

    $sizeClasses = match ($size) {
        'xs' => 'px-2.5 py-1.5 text-xs',
        'sm' => 'px-3.5 py-2 text-xs',
        'lg' => 'px-5 py-3 text-sm',
        default => 'px-4 py-2.5 text-sm',
    };

    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60';
    $widthClass = $fullWidth ? 'w-full' : '';
    $classes = trim("{$baseClasses} {$variantClasses} {$sizeClasses} {$widthClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($loading) disabled aria-busy="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
