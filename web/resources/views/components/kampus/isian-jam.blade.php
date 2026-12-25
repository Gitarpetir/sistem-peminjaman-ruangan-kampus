@props(['nama', 'label', 'kini', 'terkunci' => false])

<x-kampus.isian :label="$label" :untuk="$nama" {{ $attributes }}>
    <div class="relative">
        <x-kampus.masukan :nama="$nama" class="pr-13.75 tabular-nums" inputmode="decimal" autocomplete="off" maxlength="5" required :readonly="$terkunci" :value="str_replace(':', '.', $kini)" />
        <button
            type="button"
            class="absolute top-1.25 right-1.25 grid size-11 place-items-center rounded-13 text-redup transition-colors duration-200 hover:bg-kabut-pekat hover:text-biru aria-expanded:bg-kabut-pekat aria-expanded:text-biru"
            data-pilih-jam
            @if ($terkunci) hidden @endif
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-label="Pilih {{ Str::lower($label) }}"
        >
            <x-kampus.ikon nama="riwayat" class="size-6" />
        </button>
    </div>
</x-kampus.isian>
