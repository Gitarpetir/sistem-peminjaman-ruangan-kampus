@props(['label', 'pilihan', 'kini', 'nama' => null])

@php($terpilih = collect($pilihan)->first(fn ($butir) => (string) $butir['nilai'] === (string) $kini) ?? $pilihan[0])

<div {{ $attributes }}>
    @if ($nama)
        <input type="hidden" name="{{ $nama }}" value="{{ $terpilih['nilai'] }}">
    @endif
    <button
        type="button"
        class="group flex min-h-13.75 w-full items-center justify-between gap-2 rounded-13 border-2 border-transparent bg-kabut pr-3.25 pl-5.25 text-left font-semibold transition-colors duration-200 hover:bg-kabut-tua aria-expanded:border-biru aria-expanded:bg-white max-xs:pr-2 max-xs:pl-3.25 max-xs:text-kecil"
        data-pemilih="{{ json_encode($pilihan) }}"
        data-kini="{{ $terpilih['nilai'] }}"
       
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-label="{{ $label }}: {{ $terpilih['teks'] }}"
        data-label="{{ $label }}"
    >
        <span class="truncate" data-teks>{{ $terpilih['singkat'] ?? $terpilih['teks'] }}</span>
        <x-kampus.ikon nama="bawah" class="size-5.25 flex-none text-redup transition-transform duration-250 ease-lentur group-aria-expanded:rotate-180" />
    </button>
</div>
