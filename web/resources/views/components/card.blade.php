@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

@php
    $hasHeader = $title || $subtitle || (isset($actions) && ! $actions->isEmpty());
    $hasFooter = isset($footer) && ! $footer->isEmpty();
@endphp

<section {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    @if ($hasHeader)
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-bold text-[#14274e] sm:text-base">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>

            @if (isset($actions) && ! $actions->isEmpty())
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @if ($hasFooter)
        <div class="border-t border-slate-100 bg-slate-50/80 px-5 py-3.5">
            {{ $footer }}
        </div>
    @endif
</section>
