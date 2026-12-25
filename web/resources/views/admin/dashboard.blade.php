@extends('layouts.app')

@section('title', 'Beranda')

@php($ruteAntrean = match ($antrean->first()['jenis'] ?? null) {
    'pj' => 'admin.pj.pengajuan',
    'permanen' => 'admin.permanen.index',
    default => 'admin.peminjaman.index',
})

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
            <div class="mb-3.25 flex items-center justify-between gap-3.25">
                <h2>Berlangsung dan berikutnya</h2>
                <x-kampus.taut :href="route('admin.jadwal.kalender')">Buka jadwal</x-kampus.taut>
            </div>
            @forelse ($kegiatan as $butir)
                <x-kampus.baris :judul="$butir['mata_kuliah'] ?? $butir['keperluan']" :keterangan="$butir['ruangan'].', selesai '.$butir['jam_selesai']" :href="isset($butir['peminjaman_id']) ? route('admin.peminjaman.index', ['buka' => $butir['peminjaman_id']]) : null">
                    <x-slot:kotak>
                        <x-kampus.kotak class="font-judul text-sub font-semibold tabular-nums">{{ $butir['jam_mulai'] }}</x-kampus.kotak>
                    </x-slot:kotak>
                    <x-kampus.status class="max-md:col-start-2" :nama="$butir['berlangsung'] ? 'Berlangsung' : 'Nanti'" />
                </x-kampus.baris>
            @empty
                <p class="text-redup">Tidak ada kegiatan lagi hari ini.</p>
            @endforelse
        </section>

        <section>
            <div class="mb-3.25 flex items-center justify-between gap-3.25">
                <h2>Aktivitas terakhir</h2>
                <x-kampus.taut :href="route('admin.riwayat.index')">Lihat semua</x-kampus.taut>
            </div>
            <ul class="grid gap-3.25">
                @forelse ($aktivitas as $catatan)
                    <li>
                        <b class="block font-medium">{{ $catatan->nama_tindakan }}</b>
                        <span class="text-kecil text-redup">{{ $catatan->created_at->locale('id')->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="text-redup">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <dl class="mt-antar grid grid-cols-4 gap-5.25 rounded-34 bg-kabut p-8.5 max-laptop:mt-13.75 max-md:grid-cols-2 max-md:p-5.25">
        @foreach (['mahasiswa' => 'Mahasiswa aktif', 'dosen' => 'Dosen aktif', 'kelas_ber_pj' => 'Kelas dengan PJ', 'ruangan' => 'Ruangan aktif'] as $kunci => $label)
            <div class="flex flex-col-reverse">
                <dt class="text-redup">{{ $label }}</dt>
                <dd class="font-judul text-[33px] leading-[1.2] font-semibold tabular-nums">{{ $angka[$kunci] }}</dd>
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
