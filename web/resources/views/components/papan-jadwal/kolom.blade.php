@php($alasanTutup = $tutup($ruangKolom, $hari))
@php($celahKolom = $celah($ruangKolom, $hari))

@if ($alasanTutup)
    <div class="h-160 rounded-21 bg-[#f7f6fa] px-3.25 py-5.25 text-redup lg:max-desktop:h-180 lg:max-desktop:text-kecil">{{ $alasanTutup }}</div>
@else
    <div
        @class(['relative h-160 overflow-hidden rounded-21 bg-kabut bg-[linear-gradient(#fff_0_2px,transparent_2px)] bg-size-[100%_calc(100%/6)] lg:max-desktop:h-180', 'cursor-pointer select-none' => $celahKolom])
        @if ($celahKolom) data-celah="{{ json_encode($celahKolom) }}" data-tegak @endif
    >
        @if ($hari->isSameDay($hariIni) && $letakKini() !== null)
            <span class="pointer-events-none absolute inset-x-0 h-0.5 bg-tinta" style="top:{{ $letakKini() }}%"></span>
        @endif
        @foreach ($kegiatanPada($hari)->where('ruangan_id', $ruangKolom->id) as $acara)
            <x-jadwal.acara :kegiatan="$acara" style="top:{{ $letak($acara['jam_mulai']) }}%;height:calc({{ $panjang($acara) }}% - 4px)" />
        @endforeach
    </div>
@endif
