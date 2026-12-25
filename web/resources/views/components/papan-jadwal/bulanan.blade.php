@php
    $perTanggal = $kegiatan->groupBy('tanggal');
@endphp

<div class="grid grid-cols-7 gap-2 max-md:gap-1.25">
    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $namaHari)
        <span class="px-3.25 text-redup max-md:px-0 max-md:text-center max-md:text-kecil">{{ $namaHari }}</span>
    @endforeach

    @foreach ($hariSebulan() as $hari)
        @php
            $acaraHari = $perTanggal->get($hari->toDateString(), collect())->sortBy('jenis_kegiatan');
            $iniHari = $hari->isSameDay($hariIni);
            $luarBulan = ! $hari->isSameMonth($tanggal);
        @endphp
        <a
            href="{{ $url(['view' => 'harian', 'tanggal' => $hari->toDateString()]) }}"
            data-tetap
            aria-label="{{ $tulis($hari, 'l, j F') }}, {{ $acaraHari->count() }} kegiatan"
            @class([
                'flex min-h-26 flex-col justify-between rounded-21 p-3.25 transition duration-250 ease-lentur hover:-translate-y-0.75',
                'max-md:min-h-15 max-md:items-center max-md:rounded-13 max-md:px-0.5 max-md:py-2',
                'bg-tinta text-white' => $iniHari,
                'text-[#6f6a86] hover:bg-kabut' => $luarBulan && ! $iniHari,
                'bg-kabut hover:bg-kabut-pekat' => ! $luarBulan && ! $iniHari,
            ])
        >
            <span class="font-judul text-sub leading-none font-semibold">{{ $hari->day }}</span>
            <span class="flex flex-wrap gap-1.25 max-md:max-w-7 max-md:justify-center max-md:gap-0.5">
                @foreach ($acaraHari as $acara)
                    <i @class([
                        'size-2.25 rounded-[3px] max-md:size-1.5 max-md:rounded-xs max-md:nth-[n+7]:hidden',
                        'inset-ring inset-ring-white/70' => $iniHari,
                        match ($acara['jenis_kegiatan'] ?? 'peminjaman') {
                            'praktikum' => 'bg-biru',
                            'peminjaman' => 'bg-kuning',
                            default => 'bg-lila',
                        },
                    ])></i>
                @endforeach
            </span>
        </a>
    @endforeach
</div>
