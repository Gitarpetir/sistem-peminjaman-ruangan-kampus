@php($jenisDipilih = $jenisDipilih())

<div data-jadwal>
    <div class="mb-5.25 flex items-center justify-between gap-x-8.5 gap-y-3.25 max-laptop:flex-wrap">
        <div class="flex items-center gap-2 max-md:w-full max-xs:gap-1.25">
            <x-kampus.tombol-bulat ikon="kiri" :href="$geser(-1)" data-tetap aria-label="Sebelumnya" />
            <h2 class="max-laptop:text-sub max-md:mr-auto max-xs:text-[16px]">
                <button
                    type="button"
                    class="group flex min-h-11 items-center gap-1.25 rounded-13 pr-2 pl-3.25 font-semibold whitespace-nowrap transition-colors duration-200 hover:bg-kabut aria-expanded:bg-kabut max-xs:px-1.25"
                    data-kalender="{{ $url() }}"
                    data-kini="{{ $tanggal->toDateString() }}"
                    data-hari-ini="{{ $hariIni->toDateString() }}"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                >
                    <span class="max-md:hidden">{{ $judul() }}</span>
                    <span class="md:hidden">{{ $judul(true) }}</span>
                    <x-kampus.ikon nama="bawah" class="size-5.25 flex-none text-redup transition-transform duration-250 ease-lentur group-aria-expanded:rotate-180 max-xs:hidden" />
                </button>
            </h2>
            <x-kampus.tombol-bulat ikon="kanan" :href="$geser(1)" data-tetap aria-label="Berikutnya" />
            @unless ($tanggal->isSameDay($hariIni))
                <x-kampus.taut class="px-2 whitespace-nowrap" :href="$url(['tanggal' => $hariIni->toDateString()])" data-tetap>Hari ini</x-kampus.taut>
            @endunless
        </div>
        <x-kampus.segmen label="Rentang jadwal" :pilihan="$tampilan()" />
    </div>

    <div class="mb-5.25 flex min-h-13.75 flex-wrap items-center gap-x-5.25 gap-y-3.25 max-md:flex-nowrap max-md:justify-between">
        <x-kampus.pemilih class="w-52 max-md:w-auto max-md:max-w-58 max-md:flex-1" label="Ruangan" :pilihan="$pilihanRuang()" :kini="$url(['ruangan_id' => $ruang?->id])" />
        <x-kampus.pemilih class="w-58 max-md:hidden" label="Mata kuliah" :pilihan="$pilihanMataKuliah()" :kini="$url()" />

        <div class="flex gap-5.25 max-md:hidden" role="group" aria-label="Jenis kegiatan">
            @foreach ($jenis() as $kunci => $namaJenis)
                <a
                    href="{{ $url(['jenis' => $kunci === $jenisDipilih ? null : $kunci]) }}"
                    data-tetap
                    @if ($kunci === $jenisDipilih) aria-current="true" @endif
                    @class(['inline-flex min-h-11 items-center gap-2 font-medium underline-offset-5 transition-opacity duration-200 hover:underline', 'opacity-60' => $jenisDipilih && $kunci !== $jenisDipilih])
                >
                    <x-jadwal.tanda-jenis :jenis="$kunci" />{{ $namaJenis }}
                </a>
            @endforeach
        </div>

        @if ($bisaSaringMilik)
            <a
                class="ml-auto inline-flex min-h-11 items-center gap-2 font-medium max-md:hidden"
                href="{{ $url(['mata_kuliah_saya' => $hanyaMilikSaya() ? null : 1]) }}"
                role="switch"
                aria-checked="{{ $hanyaMilikSaya() ? 'true' : 'false' }}"
                data-tetap
            >
                Mata kuliah saya
                <x-kampus.sakelar :nyala="$hanyaMilikSaya()" />
            </a>
        @endif

        <button type="button" class="min-h-11 font-semibold text-biru md:hidden" data-buka="lembar-saring">Saring{{ $jumlahSaringan() ? " ({$jumlahSaringan()})" : '' }}</button>
    </div>

    @if ($ruangans->isEmpty() || ($viewMode === 'mingguan' && ! $ruang))
        <x-kampus.kosong judul="Belum ada ruangan aktif">Jadwal muncul setelah Admin Prodi mengaktifkan ruangan.</x-kampus.kosong>
    @else
        @include("components.papan-jadwal.{$viewMode}")
    @endif
</div>

@push('modals')
    <x-kampus.lembar id="lembar-saring" judul="Saring jadwal">
        <form class="grid gap-5.25" action="{{ $alamat }}">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
            @if ($ruang)
                <input type="hidden" name="ruangan_id" value="{{ $ruang->id }}">
            @endif

            <div class="grid gap-2">
                <span class="font-semibold">Mata kuliah</span>
                <x-kampus.pemilih label="Mata kuliah" nama="mata_kuliah_id" :pilihan="$pilihanMataKuliah(false)" :kini="$filter['mata_kuliah_id'] ?? ''" />
            </div>

            <fieldset>
                <legend class="font-semibold">Jenis kegiatan</legend>
                @foreach (['' => 'Semua jenis', ...$jenis()] as $kunci => $namaJenis)
                    <label class="flex min-h-13.75 items-center gap-2 border-b border-garis font-medium">
                        @if ($kunci)
                            <x-jadwal.tanda-jenis :jenis="$kunci" />
                        @endif
                        {{ $namaJenis }}
                        <input class="ml-auto size-6 appearance-none rounded-full border-2 border-kelabu checked:border-7 checked:border-biru" type="radio" name="jenis" value="{{ $kunci }}" @checked($kunci === ($jenisDipilih ?? ''))>
                    </label>
                @endforeach
            </fieldset>

            @if ($bisaSaringMilik)
                <label class="group flex min-h-11 items-center justify-between gap-2 font-semibold">
                    Mata kuliah saya
                    <input class="peer sr-only" type="checkbox" name="mata_kuliah_saya" value="1" @checked($hanyaMilikSaya())>
                    <x-kampus.sakelar class="peer-focus-visible:outline-3 peer-focus-visible:outline-offset-3 peer-focus-visible:outline-lila" />
                </label>
            @endif

            <div class="grid gap-2">
                <x-kampus.tombol>Terapkan</x-kampus.tombol>
                @if ($jumlahSaringan())
                    <x-kampus.tombol jenis="polos" :href="$url(['mata_kuliah_id' => null, 'jenis' => null, 'mata_kuliah_saya' => null])">Hapus saringan</x-kampus.tombol>
                @endif
            </div>
        </form>
    </x-kampus.lembar>

    <x-kampus.lembar id="lembar-kegiatan" judul="Kegiatan" label="Jenis">
        <dl class="grid gap-3.25" data-rincian></dl>
        @if (auth()->user()->role === 'admin')
            <x-kampus.tombol href="#" data-ubah hidden>Ubah jadwal tetap</x-kampus.tombol>
        @endif
        <template data-butir>
            <x-kampus.butir-data label="" />
        </template>
    </x-kampus.lembar>
@endpush
