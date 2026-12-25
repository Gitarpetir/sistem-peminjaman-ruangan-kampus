@props(['nama', 'label', 'pilihan', 'kini' => null])

<fieldset {{ $attributes->class('grid gap-2') }}>
    <legend class="mb-2 font-semibold">{{ $label }}</legend>
    <div class="flex rounded-13 bg-[#ebe7fb] p-1.25">
        @foreach ($pilihan as $nilai => $teks)
            <label class="grid min-h-11 flex-1 cursor-pointer place-items-center rounded-lg px-3.25 text-center font-medium text-redup transition-colors duration-200 hover:text-tinta has-checked:bg-white has-checked:font-semibold has-checked:text-tinta has-checked:shadow-[0_2px_8px_#1e0f7824] has-focus-visible:outline-3 has-focus-visible:outline-lila">
                <input class="sr-only" type="radio" name="{{ $nama }}" value="{{ $nilai }}" @checked((string) $nilai === (string) old($nama, $kini)) required>
                {{ $teks }}
            </label>
        @endforeach
    </div>
    <x-kampus.salah :nama="$nama" />
</fieldset>
