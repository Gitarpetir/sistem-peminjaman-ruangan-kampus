@props([
    'size' => 'md',
])

@php
    $dimensions = match ($size) {
        'sm' => 'h-9 w-9',
        'lg' => 'h-14 w-14',
        default => 'h-11 w-11',
    };
@endphp

{{-- Emblem identitas FT ULM (kuning-merah-biru khas lambang ULM) --}}
<div {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-300 via-amber-400 to-yellow-500 p-0.5 shadow-sm ring-2 ring-amber-300/40 {$dimensions}"]) }} aria-hidden="true">
    <div class="flex h-full w-full items-center justify-center rounded-full bg-[#b91c1c] text-amber-200 ring-1 ring-amber-200/80">
        <svg class="h-3/5 w-3/5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7v5c0 5.25 3.4 8.9 8 10 4.6-1.1 8-4.75 8-10V7l-8-4Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6M12 9v6" />
        </svg>
    </div>
</div>
