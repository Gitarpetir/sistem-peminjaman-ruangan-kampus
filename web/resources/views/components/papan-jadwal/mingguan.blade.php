@php($seminggu = $hariSeminggu())

<div class="grid grid-cols-[54px_repeat(6,minmax(0,1fr))] gap-2 max-desktop:gap-1.25 max-lg:hidden">
    <span></span>
    @foreach ($seminggu as $hari)
        <a
            href="{{ $url(['view' => 'harian', 'tanggal' => $hari->toDateString()]) }}"
            data-tetap
            @class([
                'rounded-13 p-2 text-center transition-colors duration-200',
                'bg-tinta text-lavender' => $hari->isSameDay($hariIni),
                'text-redup hover:bg-kabut' => ! $hari->isSameDay($hariIni),
            ])
        >
            {{ $tulis($hari, 'l') }}
            <b @class(['block font-judul text-[26px] leading-[1.1] font-semibold', 'text-white' => $hari->isSameDay($hariIni), 'text-tinta' => ! $hari->isSameDay($hariIni)])>{{ $hari->day }}</b>
        </a>
    @endforeach

    <x-jadwal.sumbu />
    @foreach ($seminggu as $hari)
        @include('components.papan-jadwal.kolom', ['ruangKolom' => $ruang])
    @endforeach
</div>
<x-jadwal.petunjuk-pesan class="max-lg:hidden" :status="$petunjukPesan()">Tarik di jam yang kosong untuk meminjam {{ $ruang->nama_singkat }}.</x-jadwal.petunjuk-pesan>

<div class="grid gap-5.25 lg:hidden">
    @foreach ($seminggu as $hari)
        @php($acaraHari = $kegiatanPada($hari))
        <section class="grid gap-2">
            <h3>{{ $sebutHari($hari) }}</h3>
            @if ($acaraHari->isEmpty())
                <p class="text-redup">{{ $tutup($ruang, $hari) ?? 'Kosong seharian' }}</p>
            @else
                <div class="grid grid-cols-2 gap-3.25 max-md:grid-cols-1 max-md:gap-2">
                    @foreach ($acaraHari as $acara)
                        <x-jadwal.acara :kegiatan="$acara" letak="agenda" />
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</div>
