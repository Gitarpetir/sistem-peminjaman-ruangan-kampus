@props([
    'name',
    'label' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
])

@php
    $inputId = $id ?? 'input-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $resolvedValue = $type === 'password' ? null : old($name, $value);
    $hasIcon = isset($icon) && ! $icon->isEmpty();
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if ($hasIcon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                {{ $icon }}
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($resolvedValue !== null) value="{{ $resolvedValue }}" @endif
            @if ($required) required @endif
            aria-invalid="{{ $hasError ? 'true' : 'false' }}"
            {{ $attributes->merge([
                'class' => 'form-input' . ($hasIcon ? ' pl-10' : '') . ($hasError ? ' form-input-error' : ''),
            ]) }}
        >
    </div>

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
