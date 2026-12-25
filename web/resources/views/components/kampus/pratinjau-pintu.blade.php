@props(['petunjuk'])

<aside
    {{ $attributes->class('group/pratinjau sticky top-5.25 overflow-hidden rounded-34 bg-gelap text-white max-lg:static max-lg:bg-adegan max-lg:-order-1 max-lg:grid max-lg:grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)]') }}
    data-pratinjau-pintu
    data-nilai=""
>
    <x-kampus.pentas-pintu mendatar />
    <div class="grid content-center gap-3.25 p-8.5 max-lg:p-5.25 max-lg:pb-11.75 max-lg:pl-2" aria-live="polite">
        <p class="font-judul text-sub leading-[1.25] font-semibold group-data-[nilai=awas]/pratinjau:text-kuning-muda group-data-[nilai=baik]/pratinjau:text-kuning group-data-[nilai=buruk]/pratinjau:text-[#ffb3a8]" data-pesan>{{ $petunjuk }}</p>
        <p class="text-lavender tabular-nums empty:hidden" data-waktu></p>
        <p class="text-kecil text-kuning-muda empty:hidden" data-catatan></p>
    </div>
</aside>
