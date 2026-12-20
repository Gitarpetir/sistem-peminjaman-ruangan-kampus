@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
])

@php
    $styles = match ($type) {
        'success' => [
            'wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'icon' => 'text-emerald-600',
            'button' => 'text-emerald-700 hover:bg-emerald-100',
        ],
        'error', 'danger' => [
            'wrapper' => 'border-rose-200 bg-rose-50 text-rose-900',
            'icon' => 'text-rose-600',
            'button' => 'text-rose-700 hover:bg-rose-100',
        ],
        'warning' => [
            'wrapper' => 'border-amber-200 bg-amber-50 text-amber-950',
            'icon' => 'text-amber-600',
            'button' => 'text-amber-800 hover:bg-amber-100',
        ],
        default => [
            'wrapper' => 'border-blue-200 bg-blue-50 text-blue-950',
            'icon' => 'text-blue-600',
            'button' => 'text-blue-700 hover:bg-blue-100',
        ],
    };
@endphp

<div
    data-alert
    role="alert"
    {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {$styles['wrapper']}"]) }}
>
    <div class="mt-0.5 shrink-0 {{ $styles['icon'] }}" aria-hidden="true">
        @if ($type === 'success')
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
            </svg>
        @elseif (in_array($type, ['error', 'danger'], true))
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
            </svg>
        @elseif ($type === 'warning')
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
        @else
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
            </svg>
        @endif
    </div>

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }} leading-relaxed">
            {{ $slot }}
        </div>
    </div>

    @if ($dismissible)
        <button
            type="button"
            data-alert-dismiss
            class="-m-1 shrink-0 rounded-lg p-1.5 transition {{ $styles['button'] }}"
            aria-label="Tutup pemberitahuan"
        >
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
    @endif
</div>
