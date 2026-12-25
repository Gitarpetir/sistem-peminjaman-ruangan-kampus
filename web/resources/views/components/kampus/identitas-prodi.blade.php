@props(['tamu' => false])

<div @class(['flex items-center gap-3.25 max-xs:text-kecil', 'text-kecil' => $tamu])>
    <span @class([
        'grid flex-none place-items-center rounded-13 bg-white p-1.25 shadow-[0_0_0_1px_var(--color-garis)]',
        'size-17 max-xs:size-13.75' => $tamu,
        'size-13.75' => ! $tamu,
    ])>
        <img class="w-full" src="{{ asset('images/ft-ulm.webp') }}" width="199" height="199" alt="Logo Fakultas Teknik ULM">
    </span>
    <p class="leading-[1.45] text-balance text-redup">
        <b class="block font-semibold text-tinta">Program Studi Teknologi Informasi</b>
        @if ($tamu)
            Fakultas Teknik<br>Universitas Lambung Mangkurat
        @else
            Fakultas Teknik, <span class="whitespace-nowrap">Universitas Lambung Mangkurat</span>
        @endif
    </p>
</div>
