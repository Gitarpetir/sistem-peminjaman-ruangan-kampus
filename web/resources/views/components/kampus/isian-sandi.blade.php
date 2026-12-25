@props([
    'nama',
    'label',
    'lengkap' => 'current-password',
    'petunjuk' => '',
])

<div class="isian">
    <label for="{{ $nama }}">{{ $label }}</label>
    <div class="berikon">
        <input
            id="{{ $nama }}"
            name="{{ $nama }}"
            type="password"
            autocomplete="{{ $lengkap }}"
            autocapitalize="none"
            spellcheck="false"
            placeholder="{{ $petunjuk }}"
            required
            @error($nama) aria-invalid="true" @enderror
            {{ $attributes }}
        >
        <button type="button" data-intip aria-controls="{{ $nama }}" aria-label="Tampilkan {{ Str::lower($label) }}" title="Tampilkan">
            <x-kampus.ikon nama="mata" />
        </button>
    </div>
</div>
