@props(['ruang', 'urutan' => 0])

@php($lab = $ruang['jenis'] === 'laboratorium')

<button
    type="button"
    {{ $attributes->class(['pintu group relative block text-center text-white data-kecil:opacity-32', 'lab' => $lab]) }}
    style="--i:{{ $urutan }}"
    data-pintu="{{ $ruang['id'] }}"
    data-terbuka="false"
    aria-label="{{ $ruang['nama'] }}"
>
    <span class="mb-3.25 block leading-[1.25] max-md:mb-2">
        <b class="block truncate font-judul text-sub leading-[1.2] font-semibold group-data-ramai/lorong:text-[16px] max-laptop:text-[16px] max-xs:text-kecil max-xs:tracking-[-.02em]">{{ $ruang['nama_singkat'] }}</b>
        <small class="text-kecil text-[#bdb3f3] transition-colors duration-300 group-data-[terbuka=true]:text-kuning"></small>
    </span>
    <x-kampus.pintu :lab="$lab" />
</button>
