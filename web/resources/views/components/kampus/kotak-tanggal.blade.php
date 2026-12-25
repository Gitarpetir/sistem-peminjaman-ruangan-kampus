@props(['tanggal'])

<span {{ $attributes->class('grid h-16.5 w-15.5 place-items-center content-center rounded-13 bg-kabut leading-[1.1] transition-colors duration-200') }}>
    <b class="font-judul text-[26px] leading-none font-semibold">{{ $tanggal->day }}</b>
    <small class="text-kecil text-redup">{{ $tanggal->locale('id')->translatedFormat('D') }}</small>
</span>
