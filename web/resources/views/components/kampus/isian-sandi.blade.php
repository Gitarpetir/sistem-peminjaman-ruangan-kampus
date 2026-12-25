@props([
    'nama',
    'label',
    'lengkap' => 'current-password',
])

<x-kampus.isian :label="$label" :untuk="$nama">
    <div class="relative">
        <x-kampus.masukan
            :nama="$nama"
            type="password"
            class="pr-13.75 [&::-ms-reveal]:hidden"
            :autocomplete="$lengkap"
            autocapitalize="none"
            spellcheck="false"
            required
            {{ $attributes }}
        />
        <button
            type="button"
            class="absolute top-1.25 right-1.25 grid size-11 place-items-center rounded-13 text-redup transition-colors duration-200 hover:bg-kabut-pekat hover:text-biru data-terlihat:text-biru"
            data-intip
            aria-controls="{{ $nama }}"
            aria-label="Tampilkan {{ Str::lower($label) }}"
            title="Tampilkan"
        >
            <x-kampus.ikon nama="mata" class="size-6" />
        </button>
    </div>
</x-kampus.isian>
