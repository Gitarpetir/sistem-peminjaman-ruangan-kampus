@props(['petunjuk'])

<aside
    {{ $attributes->class([
        'group/pratinjau sticky top-5.25 overflow-hidden rounded-34 bg-[radial-gradient(80%_50%_at_80%_0,#5b3bf5,#5b3bf500),linear-gradient(#24118f_62%,#0f0640_62%)] text-white',
        'max-md:static max-md:-order-1 max-md:grid max-md:grid-cols-[118px_minmax(0,1fr)] max-md:items-end max-md:rounded-21 max-md:bg-[linear-gradient(#24118f_80%,#0f0640_80%)]',
    ]) }}
    data-pratinjau-pintu
    data-nilai=""
>
    @foreach (['kelas' => false, 'laboratorium' => true] as $jenis => $lab)
        <span @class(['pintu mx-auto mt-8.5 block w-1/2 max-md:mt-5.25 max-md:w-19', 'lab' => $lab]) data-pintu-jenis="{{ $jenis }}" data-terbuka="false" @if ($lab) hidden @endif aria-hidden="true">
            <x-kampus.pintu :lab="$lab" />
        </span>
    @endforeach
    <div class="grid gap-3.25 px-8.5 pt-2 pb-8.5 max-md:self-center max-md:py-5.25 max-md:pr-5.25 max-md:pl-0" aria-live="polite">
        <p class="font-judul text-sub leading-[1.25] font-semibold group-data-[nilai=baik]/pratinjau:text-kuning group-data-[nilai=awas]/pratinjau:text-kuning-muda group-data-[nilai=buruk]/pratinjau:text-[#ffb3a8]" data-pesan>{{ $petunjuk }}</p>
        <p class="text-lavender tabular-nums empty:hidden" data-waktu></p>
        <p class="text-kecil text-kuning-muda empty:hidden" data-catatan></p>
    </div>
</aside>
