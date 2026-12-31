@props(['ruangan', 'pemakaian'])

<a {{ $attributes->class('group flex flex-col overflow-hidden rounded-21 bg-kabut transition-colors duration-200 hover:bg-kabut-tua') }}>
    <x-kampus.gambar-ruang class="aspect-[1.618] origin-bottom transition-transform duration-300 ease-out group-hover:scale-104" :lab="$ruangan->jenis === 'laboratorium'" :padam="! $ruangan->is_aktif" />
    <span class="grid flex-1 content-start gap-1.25 p-5.25 max-md:p-3.25 max-md:pb-5.25">
        <h2 class="text-sub max-md:text-[16px]">{{ $ruangan->nama }}</h2>
        <span>{{ $ruangan->nama_jenis }}, {{ $ruangan->kapasitas }} orang</span>
        <span class="text-redup">{{ $ruangan->ringkasan_fasilitas ?: 'Fasilitas belum dicatat' }}</span>
        @if ($ruangan->is_aktif)
            <x-kampus.tanda-ruang class="mt-2" :pemakaian="$pemakaian" />
        @else
            <x-kampus.status class="mt-2" nama="Nonaktif" />
        @endif
    </span>
</a>
