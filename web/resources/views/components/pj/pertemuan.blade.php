@props(['kegiatan', 'pertama' => false])

@php
    $tanggal = Illuminate\Support\Carbon::parse($kegiatan['tanggal'], 'Asia/Makassar')->locale('id');
    $hari = match (true) {
        $tanggal->isToday() => 'Hari ini',
        $tanggal->isTomorrow() => 'Besok',
        default => $tanggal->translatedFormat('l, F'),
    };
    $redup = $pertama ? 'text-lavender' : 'text-redup';
@endphp

<x-jadwal.tombol-kegiatan
    :kegiatan="$kegiatan"
    :attributes="$attributes->class([
        'grid min-h-55 snap-center content-between gap-8.5 rounded-21 p-5.25 text-left transition duration-200',
        'bg-malam bg-[radial-gradient(100%_90%_at_100%_0,#5b3bf5,#5b3bf500)] text-white hover:brightness-125' => $pertama,
        'bg-kabut hover:bg-kabut-tua' => ! $pertama,
    ])"
>
    <span>
        <b class="block font-judul text-[42px] leading-[.95] font-semibold">{{ $tanggal->day }}</b>
        <span @class($redup)>{{ $hari }}</span>
    </span>
    <span>
        <b class="block font-semibold tabular-nums">{{ $kegiatan['jam_mulai'] }}–{{ $kegiatan['jam_selesai'] }}</b>
        <span @class($redup)>{{ $kegiatan['ruangan'] }}, {{ $kegiatan['jenis'] === 'perubahan_sementara' ? 'dipindahkan' : $kegiatan['jenis_kegiatan'] }}</span>
    </span>
</x-jadwal.tombol-kegiatan>
