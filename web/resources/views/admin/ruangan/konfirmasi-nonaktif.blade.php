@extends('layouts.app')

@section('title', "Nonaktifkan {$ruangan->nama}")

@php
    $bisa = $dampak['bisa_dinonaktifkan'];
    $penahan = $dampak['pertemuan']->count() + $dampak['peminjaman_disetujui']->count();
    $kelompok = array_filter([
        'Kuliah dan praktikum' => $dampak['pertemuan']->map(fn (array $butir) => [...$butir, 'judul' => "{$butir['mata_kuliah']}, {$butir['kelas']}"]),
        'Peminjaman yang disetujui' => $dampak['peminjaman_disetujui']->map(fn (array $butir) => [...$butir, 'judul' => "{$butir['keperluan']}, {$butir['pemohon']}"]),
        'Pengajuan yang masih menunggu' => $dampak['peminjaman_menunggu']->map(fn (array $butir) => [...$butir, 'judul' => "{$butir['keperluan']}, {$butir['pemohon']}"]),
    ], fn ($daftar) => $daftar->isNotEmpty());
@endphp

@section('atas')
    <x-kampus.kembali :href="route('admin.ruangan.edit', $ruangan)">{{ $ruangan->nama }}</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Nonaktifkan {{ $ruangan->nama }}</h1>
        <p class="mt-3.25 text-lavender">Ruangan nonaktif tidak menerima jadwal atau peminjaman baru. Riwayatnya tetap tersimpan.</p>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] items-start gap-antar max-laptop:grid-cols-1 max-laptop:gap-13.75">
        <section class="grid gap-5.25">
            @if (! $ruangan->is_aktif)
                <h2>Ruangan ini sudah nonaktif</h2>
            @elseif ($bisa)
                <div>
                    <h2>Tidak ada jadwal yang terganggu</h2>
                    <p class="mt-2 text-redup">Kamu bisa mengaktifkannya lagi kapan saja.</p>
                </div>
                <form method="POST" action="{{ route('admin.ruangan.status', $ruangan) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_aktif" value="0">
                    <x-kampus.tombol jenis="gelap" class="max-md:w-full">Nonaktifkan ruangan</x-kampus.tombol>
                </form>
            @else
                <div>
                    <h2>{{ $penahan }} kegiatan masih memakai ruangan ini</h2>
                    <p class="mt-2 text-redup">Pindahkan kuliah dan praktikumnya, lalu batalkan peminjaman yang sudah disetujui. Setelah itu, ruangan bisa dinonaktifkan.</p>
                </div>
            @endif
        </section>

        <div class="grid gap-8.5">
            @foreach ($kelompok as $judulKelompok => $daftar)
                <section>
                    <h2 class="mb-2 text-sub">{{ $judulKelompok }} ({{ $daftar->count() }})</h2>
                    @foreach ($daftar as $butir)
                        @php($tanggal = Illuminate\Support\Carbon::parse($butir['tanggal'])->locale('id'))
                        <x-kampus.baris :judul="$butir['judul']" :keterangan="$tanggal->translatedFormat('l, j F Y').', '.str_replace(':', '.', $butir['jam_mulai'].'–'.$butir['jam_selesai'])" :href="isset($butir['pemohon']) ? route('admin.peminjaman.index', ['buka' => $butir['id']]) : null">
                            <x-slot:kotak>
                                <x-kampus.kotak-tanggal :tanggal="$tanggal" />
                            </x-slot:kotak>
                        </x-kampus.baris>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>
@endsection
