@props(['tanggal'])

<x-kampus.kotak {{ $attributes }}>
    <b class="font-judul text-[26px] leading-none font-semibold">{{ $tanggal->day }}</b>
    <small class="text-kecil text-redup">{{ $tanggal->locale('id')->translatedFormat('D') }}</small>
</x-kampus.kotak>
