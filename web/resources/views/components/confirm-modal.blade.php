@props([
    'id',
    'title' => 'Konfirmasi Tindakan',
    'description' => null,
    'action' => null,
    'method' => 'POST',
    'confirmText' => 'Konfirmasi',
    'cancelText' => 'Kembali',
    'variant' => 'primary',
])

@php
    $iconWrapper = match ($variant) {
        'danger' => 'bg-rose-100 text-rose-600',
        'warning' => 'bg-amber-100 text-amber-700',
        default => 'bg-blue-100 text-blue-700',
    };

    $confirmButtonClass = match ($variant) {
        'danger' => 'btn-danger',
        'warning' => 'inline-flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2',
        default => 'btn-primary',
    };

    $httpMethod = strtoupper($method);
@endphp

<div
    id="{{ $id }}"
    data-modal
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="{{ $id }}-title"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $iconWrapper }}" aria-hidden="true">
                    @if ($variant === 'danger' || $variant === 'warning')
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    @else
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <h3 id="{{ $id }}-title" class="text-base font-semibold text-slate-900">
                        {{ $title }}
                    </h3>

                    @if ($description)
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                            {{ $description }}
                        </p>
                    @endif

                    @if (! $slot->isEmpty())
                        <div class="mt-3 text-sm text-slate-700">
                            {{ $slot }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
            <button type="button" data-modal-close class="btn-secondary">
                {{ $cancelText }}
            </button>

            @if ($action)
                <form id="{{ $id }}-form" method="{{ $httpMethod === 'GET' ? 'GET' : 'POST' }}" action="{{ $action }}">
                    @if ($httpMethod !== 'GET')
                        @csrf
                    @endif
                    @if (! in_array($httpMethod, ['GET', 'POST'], true))
                        @method($httpMethod)
                    @endif
                    <button type="submit" class="w-full sm:w-auto {{ $confirmButtonClass }}">
                        {{ $confirmText }}
                    </button>
                </form>
            @else
                <button type="button" data-modal-confirm class="{{ $confirmButtonClass }}">
                    {{ $confirmText }}
                </button>
            @endif
        </div>
    </div>
</div>
