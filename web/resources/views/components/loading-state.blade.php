@props([
    'label' => 'Memuat data...',
    'variant' => 'spinner',
    'rows' => 3,
])

<div
    role="status"
    aria-live="polite"
    {{ $attributes->merge(['class' => $variant === 'skeleton' ? 'space-y-3 p-5' : 'flex flex-col items-center justify-center gap-3 px-6 py-10 text-center']) }}
>
    @if ($variant === 'skeleton')
        @for ($i = 0; $i < (int) $rows; $i++)
            <div class="flex animate-pulse items-center gap-4">
                <div class="h-10 w-10 shrink-0 rounded-xl bg-slate-200"></div>
                <div class="flex-1 space-y-2">
                    <div class="h-3.5 w-1/3 rounded bg-slate-200"></div>
                    <div class="h-3 w-2/3 rounded bg-slate-100"></div>
                </div>
                <div class="h-6 w-20 rounded-md bg-slate-200"></div>
            </div>
        @endfor
        <span class="sr-only">{{ $label }}</span>
    @else
        <svg class="h-8 w-8 animate-spin text-[#275dad]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
        </svg>
        <p class="text-xs font-medium text-slate-600 sm:text-sm">{{ $label }}</p>
    @endif
</div>
