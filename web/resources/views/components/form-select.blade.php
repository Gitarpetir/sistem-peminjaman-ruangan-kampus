@props([
    'name',
    'label' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'required' => false,
    'hint' => null,
])

@php
    $selectId = $id ?? 'select-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $currentValue = (string) old($name, $selected ?? '');
@endphp

<div>
    @if ($label)
        <label for="{{ $selectId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        {{ $attributes->merge([
            'class' => 'form-input' . ($hasError ? ' form-input-error' : ''),
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if (! empty($options))
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($currentValue === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
