@extends('layouts.app')

@section('title', 'Beranda')

@section('latar')
    <div class="absolute inset-x-0 bottom-0 h-53.5 border-t-8 border-[#4a32dc] bg-[image:var(--background-image-ubin),linear-gradient(#1d0d70,#0d0538)] bg-size-[max(100%,1200px)_100%,auto] bg-top max-md:h-20.5" aria-hidden="true"></div>
@endsection

@php
    $angkaSetel = 'font-judul text-sub leading-[1.3] font-semibold whitespace-nowrap max-md:text-[16px]';
    $urlPeminjaman = Route::has('mahasiswa.peminjaman.index') ? route('mahasiswa.peminjaman.index') : null;
    $urlAjukan = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : null;
    $urlJadiPj = Route::has('mahasiswa.pj.pengajuan') ? route('mahasiswa.pj.pengajuan') : null;
@endphp

@section('atas')
    <div class="relative grid" data-lorong
        data-tanggal="{{ $tanggal }}"
        data-akhir-semester="{{ $akhirSemester }}"
        data-alamat="{{ route('mahasiswa.ketersediaan.denah') }}"
        data-denah="{{ $denah->toJson() }}">
        <div class="flex flex-wrap items-end justify-between gap-x-8.5 gap-y-5.25 py-sedang max-md:gap-5.25 max-md:pt-2 max-md:pb-3.25">
            <div>
                <div class="mb-3.25 flex flex-wrap items-center gap-x-3.25 gap-y-2 text-lavender">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white/10 px-3.25 font-semibold text-white inset-ring inset-ring-white/20 transition-colors duration-200 before:size-2.5 before:rounded-full before:bg-lavender hover:bg-white/20 aria-pressed:bg-kuning aria-pressed:text-tinta aria-pressed:before:animate-pulse aria-pressed:before:bg-merah"
                        data-atur="sekarang"
                        aria-pressed="false"
                    >Sekarang</button>
                    <p data-teks="petunjuk">Geser jamnya, lalu pilih pintu yang terbuka.</p>
                </div>
                <h1 class="min-h-[2.04em]">
                    <span data-teks="judul" aria-live="polite">Ruangan kosong</span><br>
                    <span class="text-kuning tabular-nums"><span data-teks="jam"></span><span data-teks="zona" hidden> WITA</span></span>
                </h1>
            </div>

            <div class="grid grid-cols-[268px_208px_208px] rounded-21 bg-white/10 inset-ring inset-ring-white/15 max-md:w-full max-md:grid-cols-2" role="group" aria-label="Atur pencarian">
                <x-kampus.setel class="max-md:col-span-full">
                    <x-kampus.setel-tombol ikon="kiri" data-hari="-1" aria-label="Hari sebelumnya" />
                    <x-kampus.setel-pilih label="Tanggal" data-atur="tanggal" aria-haspopup="dialog">
                        <b class="{{ $angkaSetel }}" data-teks="tanggal"></b>
                    </x-kampus.setel-pilih>
                    <x-kampus.setel-tombol ikon="kanan" data-hari="1" aria-label="Hari berikutnya" />
                </x-kampus.setel>
                <x-kampus.setel class="before:absolute before:inset-y-5 before:left-0 before:w-px before:bg-white/20 max-md:before:inset-[0_0_auto_16px] max-md:before:h-px max-md:before:w-auto">
                    <x-kampus.setel-tombol ikon="kurang" data-durasi="-1" aria-label="Kurangi satu SKS" />
                    <span class="flex-1 text-center">
                        <small class="block text-kecil leading-[1.3] text-lavender"><span class="max-md:hidden">Durasi </span><span data-teks="sks"></span></small>
                        <b class="{{ $angkaSetel }}" data-teks="durasi" aria-live="polite"></b>
                    </span>
                    <x-kampus.setel-tombol ikon="tambah" data-durasi="1" aria-label="Tambah satu SKS" />
                </x-kampus.setel>
                <x-kampus.setel class="before:absolute before:inset-y-5 before:left-0 before:w-px before:bg-white/20 max-md:after:absolute max-md:after:inset-[0_16px_auto_0] max-md:after:h-px max-md:after:bg-white/20">
                    <x-kampus.setel-pilih label="Jumlah orang" panah data-atur="orang" aria-haspopup="listbox">
                        <b class="{{ $angkaSetel }}" data-teks="orang"></b>
                    </x-kampus.setel-pilih>
                </x-kampus.setel>
            </div>
        </div>

        <x-kampus.tanaman class="-left-19" />
        <x-kampus.tanaman class="-right-19 -scale-x-100" />

        <div
            class="group/lorong relative grid grid-cols-[repeat(var(--kolom),minmax(0,1fr))] gap-5.25 data-ramai:gap-3.25 max-laptop:gap-3.25 max-md:order-2 max-md:grid-cols-4 max-md:gap-x-3.25 max-md:gap-y-1.25 max-xs:gap-x-2"
            style="--kolom:{{ max(8, $denah->count()) }}"
            @if ($denah->count() > 8) data-ramai @endif
        >
            @foreach ($denah as $ruang)
                <x-kampus.pintu-ruang :ruang="$ruang" :urutan="$loop->index" />
            @endforeach
        </div>

        <div class="relative pt-1.25 max-md:order-1 max-md:mb-5.25 max-md:p-0">
            <input class="penggeser" type="range" data-penggeser min="360" max="1080" step="10" value="780" aria-label="Jam mulai">
            <div class="flex justify-between px-1.25 text-kecil text-[#bdb3f3] tabular-nums"><span>06.00</span><span>09.00</span><span>12.00</span><span>15.00</span><span>18.00</span></div>
        </div>
    </div>
@endsection

@section('content')
    <div @class(['grid grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] items-start gap-antar max-laptop:grid-cols-1' => $kelasBerikutnya || $urlJadiPj])>
        @if ($kelasBerikutnya)
            <x-kampus.kartu-emas>
                <div class="flex justify-between gap-3.25 font-semibold"><span>Kelas berikutnya</span><span>{{ $kelasBerikutnya['mulai_dalam'] }}</span></div>
                <div class="font-judul text-angka leading-[.86] font-semibold tracking-[-.05em] tabular-nums">{{ $kelasBerikutnya['jam_mulai'] }}</div>
                <div>
                    <h2>{{ $kelasBerikutnya['mata_kuliah'] }}</h2>
                    <p>{{ $kelasBerikutnya['kelas'] }} di {{ $kelasBerikutnya['ruangan'] }}, selesai {{ $kelasBerikutnya['jam_selesai'] }}</p>
                </div>
                <x-kampus.tombol jenis="gelap" class="justify-self-start" :href="route('mahasiswa.jadwal.index', ['tanggal' => $kelasBerikutnya['tanggal'], 'mata_kuliah_saya' => 1])">Lihat jadwal</x-kampus.tombol>
            </x-kampus.kartu-emas>
        @elseif ($urlJadiPj)
            <x-kampus.kartu-emas>
                <h2>Pegang mata kuliahmu sebagai PJ</h2>
                <p>PJ bisa memindahkan jadwal kelasnya sendiri.</p>
                <x-kampus.tombol jenis="gelap" class="justify-self-start" :href="$urlJadiPj">Lihat kelas</x-kampus.tombol>
            </x-kampus.kartu-emas>
        @endif

        <section>
            <div class="mb-3.25 flex items-center justify-between gap-3.25">
                <h2>Peminjamanmu</h2>
                @if ($urlPeminjaman)
                    <x-kampus.taut :href="$urlPeminjaman">Lihat semua</x-kampus.taut>
                @endif
            </div>
            @forelse ($pengajuanTerbaru as $pinjam)
                <x-kampus.baris-pinjam :pinjam="$pinjam" />
            @empty
                <p class="text-redup">Belum ada peminjaman.</p>
            @endforelse
        </section>
    </div>
@endsection

@push('modals')
    <x-kampus.lembar id="lembar-ruang" judul="Ruangan" :data-ajukan="$urlAjukan" :data-jadwal="route('mahasiswa.jadwal.index')">
        <div>
            <x-kampus.tanda-ruang class="mb-3.25" data-ruang="tanda" />
            <b data-ruang="hari"></b>
            <p class="text-redup" data-ruang="kosong"></p>
            <div class="mt-2 flex flex-wrap gap-2 tabular-nums" data-ruang="sela"></div>
        </div>
        <dl class="grid gap-3.25">
            <x-kampus.butir-data label="Kapasitas" data-ruang="kapasitas" />
            <x-kampus.butir-data label="Fasilitas" data-ruang="fasilitas" />
        </dl>
        <div class="grid gap-2">
            <x-kampus.tombol jenis="polos" href="#" data-ruang="jadwal">Lihat jadwal seminggu</x-kampus.tombol>
            <x-kampus.tombol jenis="polos" href="#" data-ruang="rincian">Rincian ruangan</x-kampus.tombol>
        </div>
    </x-kampus.lembar>
@endpush
