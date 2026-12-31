@props(['ruang', 'urutan' => 0])

@php($lab = $ruang['jenis'] === 'laboratorium')

<button
    type="button"
    {{ $attributes->class([
        'pintu group relative block text-center text-white data-kecil:opacity-32',
        'max-md:nth-[-n+4]:[&_.kusen]:after:absolute max-md:nth-[-n+4]:[&_.kusen]:after:-inset-x-4.75 max-md:nth-[-n+4]:[&_.kusen]:after:top-full max-md:nth-[-n+4]:[&_.kusen]:after:h-1 max-md:nth-[-n+4]:[&_.kusen]:after:bg-[#4a32dc]',
        'lab' => $lab,
    ]) }}
    style="--i:{{ $urutan }}"
    data-pintu="{{ $ruang['id'] }}"
    data-terbuka="false"
    aria-label="{{ $ruang['nama'] }}"
>
    <span class="mb-3.25 block leading-[1.25] max-md:mb-2">
        <b class="block truncate font-judul text-sub leading-[1.2] font-semibold group-data-ramai/lorong:text-[16px] max-laptop:text-[16px] max-xs:text-kecil max-xs:tracking-[-.02em]">{{ $ruang['nama_singkat'] }}</b>
        <x-kampus.tanda-ruang class="mt-1.25 min-h-12.5 flex-col justify-start text-lavender max-md:[&>small]:text-[12px] max-md:[&>small]:tracking-[-.02em] max-xs:[&>b]:px-1.25 max-xs:[&>b]:before:hidden" />
    </span>
    <x-kampus.pintu :lab="$lab" />
</button>
