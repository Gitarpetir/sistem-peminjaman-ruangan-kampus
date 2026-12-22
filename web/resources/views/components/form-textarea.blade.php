@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
    'required' => false,
    'hint' => null,
])

@php
    $textareaId = $id ?? 'textarea-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $resolvedValue = old($name, $value ?? '');
@endphp

<div>
    @if ($label)
        <label for="{{ $textareaId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        {{ $attributes->merge([
            'class' => 'form-input' . ($hasError ? ' form-input-error' : ''),
        ]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
