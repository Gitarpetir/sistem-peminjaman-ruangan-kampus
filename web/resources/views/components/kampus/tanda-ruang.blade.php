@props(['status' => '', 'pemakaian' => null])

<span
    {{ $attributes->class('group/tanda flex min-h-6.5 flex-wrap items-center gap-x-2 gap-y-0.5 text-kecil tabular-nums') }}
    data-tanda
    data-status="{{ $status }}"
    @if ($pemakaian) data-tanda-kini="{{ json_encode($pemakaian) }}" @endif
>
    <b @class([
        'inline-flex items-center gap-1.25 rounded-full bg-kabut-pekat px-2 leading-6.5 font-semibold whitespace-nowrap text-redup empty:hidden',
        'before:size-2 before:flex-none before:rounded-full before:bg-current',
        'group-data-[status=Kosong]/tanda:bg-hijau group-data-[status=Kosong]/tanda:text-white',
        'group-data-[status=Terisi]/tanda:bg-merah group-data-[status=Terisi]/tanda:text-white group-data-[status=Terisi]/tanda:before:h-0.75 group-data-[status=Terisi]/tanda:before:w-2.25',
        'group-data-[status=Dipinjam]/tanda:bg-kuning group-data-[status=Dipinjam]/tanda:text-tinta',
    ])>{{ $status }}</b>
    <small class="text-kecil empty:hidden">{{ $slot }}</small>
</span>
