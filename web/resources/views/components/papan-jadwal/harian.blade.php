<div class="max-lg:hidden">
    <div class="grid grid-cols-[150px_minmax(0,1fr)] max-desktop:grid-cols-[89px_minmax(0,1fr)]" aria-hidden="true">
        <div class="relative col-start-2 h-8 text-kecil text-redup tabular-nums">
            @foreach (range(6, 18, 2) as $jam)
                @php($posisi = ($jam - 6) / 12 * 100)
                <span @class(['absolute', '-translate-x-1/2' => ! $loop->first && ! $loop->last, '-translate-x-full' => $loop->last]) style="left:{{ $posisi }}%" data-label-jam="{{ $posisi }}" data-hari="{{ $tanggal->toDateString() }}">{{ sprintf('%02d.00', $jam) }}</span>
            @endforeach
            <span class="absolute z-2 -translate-x-1/2 rounded-full bg-tinta px-2 font-semibold text-white" data-garis-kini="{{ $tanggal->toDateString() }}" data-jam hidden></span>
        </div>
    </div>

    @foreach ($lajur() as $ruangLajur)
        @php($alasanTutup = $tutup($ruangLajur, $tanggal))
        @php($celahLajur = $celah($ruangLajur, $tanggal))
        <div class="grid grid-cols-[150px_minmax(0,1fr)] items-center py-1.25 max-desktop:grid-cols-[89px_minmax(0,1fr)]">
            <a class="group flex min-h-11 flex-col justify-center" href="{{ $url(['view' => 'mingguan', 'ruangan_id' => $ruangLajur->id]) }}" data-tetap title="Lihat {{ $ruangLajur->nama }} seminggu">
                <b class="font-judul leading-[1.3] font-semibold transition-colors duration-200 group-hover:text-biru">{{ $ruangLajur->nama_singkat }}</b>
                <small class="text-kecil text-redup">{{ $ruangLajur->kapasitas }} orang</small>
                @if ($pemakaianKini->has($ruangLajur->id))
                    <x-kampus.tanda-ruang class="[&>small]:hidden" :pemakaian="$pemakaianKini[$ruangLajur->id]" />
                @endif
            </a>
            @if ($alasanTutup)
                <div class="flex h-22.25 items-center rounded-21 bg-[#f7f6fa] px-5.25 text-redup">{{ $alasanTutup }}</div>
            @else
                <div
                    @class(['relative h-22.25 overflow-hidden rounded-21 bg-kabut bg-[linear-gradient(90deg,#fff_0_2px,transparent_2px)] bg-size-[calc(100%/6)_100%]', 'cursor-pointer touch-pan-y select-none' => $celahLajur])
                    @if ($celahLajur) data-celah="{{ json_encode($celahLajur) }}" @endif
                >
                    <span class="pointer-events-none absolute inset-y-0 w-0.5 bg-tinta" data-garis-kini="{{ $tanggal->toDateString() }}" hidden></span>
                    @foreach ($kegiatan->where('ruangan_id', $ruangLajur->id) as $acara)
                        <x-jadwal.acara :kegiatan="$acara" letak="lajur" style="left:{{ $letak($acara['jam_mulai']) }}%;width:calc({{ $panjang($acara) }}% - 4px)" />
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
    <x-jadwal.petunjuk-pesan :status="$petunjukPesan()">Tarik di jam yang kosong untuk meminjam ruangan.</x-jadwal.petunjuk-pesan>
</div>

<div class="lg:hidden">
    @if ($ruang)
        <div class="grid grid-cols-[52px_minmax(0,1fr)]">
            <x-jadwal.sumbu />
            @include('components.papan-jadwal.kolom', ['ruangKolom' => $ruang, 'hari' => $tanggal])
        </div>
        <x-jadwal.petunjuk-pesan :status="$petunjukPesan()">Ketuk jam yang kosong untuk meminjam ruangan.</x-jadwal.petunjuk-pesan>
    @elseif ($kegiatan->isNotEmpty())
        <div class="grid grid-cols-2 gap-3.25 max-md:grid-cols-1 max-md:gap-2">
            @foreach ($kegiatan as $acara)
                <x-jadwal.acara :kegiatan="$acara" letak="agenda" :keterangan="$ruangans->find($acara['ruangan_id'])->nama_singkat" />
            @endforeach
        </div>
    @elseif ($tanggal->isSunday())
        <x-kampus.kosong judul="Hari Minggu tutup">Semua ruangan buka lagi hari Senin.</x-kampus.kosong>
    @else
        <x-kampus.kosong judul="Tidak ada kegiatan">Coba tanggal atau saringan lain.</x-kampus.kosong>
    @endif
</div>
