@extends('layouts.app')

@section('title', 'Beranda')

@php
    $ruteAntrean = match ($antrean->first()['jenis'] ?? null) {
        'pj' => 'admin.pj.pengajuan',
        'permanen' => 'admin.permanen.index',
        default => 'admin.peminjaman.index',
    };
    $tanggalKegiatan = $kegiatan->first()['tanggal'] ?? null;
    $hariIni = today('Asia/Makassar')->toDateString();
    $hariKegiatan = $tanggalKegiatan && $tanggalKegiatan > $hariIni
        ? 'Hari ini tidak ada lagi. Berikutnya '.Illuminate\Support\Carbon::parse($tanggalKegiatan)->locale('id')->translatedFormat('l, j F').'.'
        : null;
@endphp

@section('atas')
    <div @class(['grid items-center gap-13.75 pt-atas pb-8.5', 'grid-cols-[minmax(0,1.618fr)_minmax(420px,1fr)] max-laptop:grid-cols-1 max-laptop:gap-8.5' => $antrean->isNotEmpty()])>
        <div>
            <h1>{{ $totalMenunggu ? "{$totalMenunggu} pengajuan menunggu keputusanmu" : 'Semua pengajuan sudah diproses' }}</h1>
            <p class="mt-3.25 text-lavender">{{ now('Asia/Makassar')->locale('id')->translatedFormat('l, j F Y') }}</p>
            @if ($totalMenunggu || $pesanBaru)
                <div class="mt-8.5 flex flex-wrap gap-2 max-md:mt-5.25">
                    @if ($totalMenunggu)
                        <x-kampus.tombol jenis="terang" :href="route($ruteAntrean, ['status' => 'menunggu'])">Lihat semua</x-kampus.tombol>
                    @endif
                    @if ($pesanBaru)
                        <x-kampus.tombol jenis="terang" :href="route('admin.kontak-admin.index', ['status' => 'baru'])">{{ $pesanBaru }} pesan mahasiswa</x-kampus.tombol>
                    @endif
                </div>
            @endif
        </div>
        @if ($antrean->isNotEmpty())
            <div class="relative min-h-91" data-tumpukan>
                @foreach ($antrean->reverse() as ['jenis' => $jenis, 'item' => $item])
                    @if ($jenis === 'peminjaman')
                        <x-peminjaman.kartu :pinjam="$item" :sendirian="$antrean->count() === 1" />
                    @elseif ($jenis === 'permanen')
                        <x-permanen.kartu :usulan="$item" :sendirian="$antrean->count() === 1" />
                    @else
                        <x-pj.kartu :item="$item" :sendirian="$antrean->count() === 1" />
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:grid-cols-1 max-laptop:gap-13.75">
        <section>
            <div class="mb-3.25">
                <div class="flex items-center justify-between gap-3.25">
                    <h2>Berlangsung dan berikutnya</h2>
                    <x-kampus.taut :href="route('admin.jadwal.kalender', array_filter(['tanggal' => $tanggalKegiatan]))">Buka jadwal</x-kampus.taut>
                </div>
                @if ($hariKegiatan)
                    <p class="text-redup">{{ $hariKegiatan }}</p>
                @endif
            </div>
            @forelse ($kegiatan as $butir)
                <x-kampus.baris :judul="$butir['mata_kuliah'] ?? $butir['keperluan']" :keterangan="$butir['ruangan'].', selesai '.$butir['jam_selesai']" :href="isset($butir['peminjaman_id']) ? route('admin.peminjaman.index', ['buka' => $butir['peminjaman_id']]) : null">
                    <x-slot:kotak>
                        <x-kampus.kotak class="font-judul text-sub font-semibold tabular-nums">{{ $butir['jam_mulai'] }}</x-kampus.kotak>
                    </x-slot:kotak>
                    <x-kampus.status class="max-md:col-start-2" :nama="$butir['berlangsung'] ? 'Berlangsung' : 'Nanti'" />
                </x-kampus.baris>
            @empty
                <x-kampus.kosong judul="Belum ada kegiatan">Tidak ada kuliah atau peminjaman sampai seminggu ke depan.</x-kampus.kosong>
            @endforelse
        </section>

        <section class="rounded-34 bg-kabut p-8.5 max-md:p-5.25">
            <div class="mb-5.25 flex flex-wrap items-center justify-between gap-x-3.25">
                <h2>Aktivitas terakhir</h2>
                <x-kampus.taut :href="route('admin.riwayat.index')">Lihat semua</x-kampus.taut>
            </div>
            <ul class="grid">
                @forelse ($aktivitas as $catatan)
                    <li class="relative pb-5.25 pl-8.5 before:absolute before:top-2 before:left-0 before:size-3.25 before:rounded-full before:border-3 before:border-biru before:bg-white not-last:after:absolute not-last:after:top-6.5 not-last:after:bottom-0 not-last:after:left-1.5 not-last:after:w-0.5 not-last:after:bg-lavender last:pb-0">
                        <b class="block font-medium">{{ $catatan->nama_tindakan }}</b>
                        <span class="text-kecil text-redup">{{ $catatan->created_at->locale('id')->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="text-redup">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <dl class="mt-13.75 grid grid-cols-4 gap-5.25 max-laptop:grid-cols-2 max-md:gap-3.25">
        @foreach (['mahasiswa' => ['Mahasiswa aktif', 'pengguna'], 'dosen' => ['Dosen aktif', 'dosen'], 'kelas_ber_pj' => ['Kelas dengan PJ', 'pj'], 'ruangan' => ['Ruangan aktif', 'ruangan']] as $kunci => [$label, $ikon])
            <div class="grid grid-cols-[55px_minmax(0,1fr)] items-center gap-x-3.25 rounded-21 bg-kabut p-5.25 max-md:grid-cols-[44px_minmax(0,1fr)] max-md:gap-x-2 max-md:p-3.25 max-md:leading-[1.4] max-xs:grid-cols-1 max-xs:gap-y-2">
                <span class="row-span-2 grid size-13.75 place-items-center rounded-13 bg-white text-biru max-md:size-11 max-xs:row-span-1" aria-hidden="true"><x-kampus.ikon :nama="$ikon" class="size-6.5" /></span>
                <dd class="font-judul text-[33px] leading-[1.1] font-semibold tabular-nums">{{ $angka[$kunci] }}</dd>
                <dt class="text-redup">{{ $label }}</dt>
            </div>
        @endforeach
    </dl>
@endsection

@push('modals')
    @foreach ($antrean as ['jenis' => $jenis, 'item' => $item])
        @if ($jenis === 'peminjaman')
            <x-peminjaman.lembar-admin :pinjam="$item" />
        @elseif ($jenis === 'permanen')
            <x-permanen.lembar :usulan="$item" admin />
        @else
            <x-pj.lembar :item="$item" />
        @endif
    @endforeach
@endpush
