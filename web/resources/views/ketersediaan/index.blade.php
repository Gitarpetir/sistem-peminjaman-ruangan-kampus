@extends('layouts.app')

@section('title', 'Cek ketersediaan')
@section('header', 'Cek ketersediaan')
@section('subheader', 'Isi waktunya, lalu pilih ruangan yang kosong.')

@php
    use App\View\Components\SaringanRuangan;

    $tanggal = Illuminate\Support\Carbon::parse($selectedDate, 'Asia/Makassar')->locale('id');
    $rentang = str_replace(':', '.', "{$selectedStartTime}–{$selectedEndTime}");
    $kini = fn (string $kolom, string $awal = '') => old($kolom, request($kolom)) ?? $awal;
    $terpilih = request()->integer('ruangan_id');
    $bisaDipakai = $focusedRoom && $availableRooms->contains('id', $focusedRoom->id);
    $peran = $admin ? 'admin' : 'mahasiswa';
    $jadwalSeminggu = $admin ? 'admin.jadwal.kalender' : 'mahasiswa.jadwal.index';
    $rincianRuangan = $admin ? 'admin.ruangan.edit' : 'mahasiswa.ruangan.show';

    $isian = ['tanggal' => $selectedDate, 'jam_mulai' => $selectedStartTime, 'jam_selesai' => $selectedEndTime];
    $urlRuang = fn (int $id) => route("{$peran}.ketersediaan.index", [...request()->only(['jenis', 'kapasitas_min']), ...$isian, 'ruangan_id' => $id]);
    $urlPinjam = fn (array $waktu = []) => route('mahasiswa.peminjaman.create', ['ruangan_id' => $focusedRoom->id, ...$isian, ...$waktu]);
@endphp

@section('content')
    <form class="mb-antar grid gap-5.25" action="{{ route("{$peran}.ketersediaan.index") }}" data-isian-waktu novalidate>
        @if ($terpilih)
            <input type="hidden" name="ruangan_id" value="{{ $terpilih }}">
        @endif

        <div class="grid grid-cols-[1.618fr_1fr_1fr_1.618fr_1.618fr_auto] items-end gap-3.25 max-laptop:grid-cols-6 max-md:grid-cols-2">
            <x-kampus.isian-tanggal class="max-laptop:col-span-2 max-md:col-span-full" nama="tanggal" label="Tanggal" :kini="$kini('tanggal', $selectedDate)" />
            <x-kampus.isian-jam class="max-laptop:col-span-2 max-md:col-span-1" nama="jam_mulai" label="Jam mulai" :kini="$kini('jam_mulai', $selectedStartTime)" />
            <x-kampus.isian-jam class="max-laptop:col-span-2 max-md:col-span-1" nama="jam_selesai" label="Jam selesai" :kini="$kini('jam_selesai', $selectedEndTime)" />
            <div class="grid gap-2 max-laptop:col-span-2 max-md:col-span-1 max-xs:col-span-full">
                <span class="font-semibold">Jenis</span>
                <x-kampus.pemilih class="max-md:[&_button]:pr-2 max-md:[&_button]:pl-3.25" label="Jenis ruangan" nama="jenis" :pilihan="SaringanRuangan::pilihanJenis('Semua')" :kini="$kini('jenis')" />
            </div>
            <div class="grid gap-2 max-laptop:col-span-2 max-md:col-span-1 max-xs:col-span-full">
                <span class="font-semibold">Kapasitas</span>
                <x-kampus.pemilih class="max-md:[&_button]:pr-2 max-md:[&_button]:pl-3.25" label="Kapasitas" nama="kapasitas_min" :pilihan="SaringanRuangan::pilihanKapasitas($daftarKapasitas, $kini('kapasitas_min'), 'Semua')" :kini="$kini('kapasitas_min')" />
            </div>
            <x-kampus.tombol class="max-laptop:col-span-2 max-md:col-span-full">Cari</x-kampus.tombol>
        </div>

        @if ($errors->any())
            <x-kampus.galat>{{ $errors->first() }}</x-kampus.galat>
        @endif
    </form>

    @if ($tanggal->isSunday())
        <x-kampus.kosong judul="Hari Minggu tutup">Pilih tanggal lain dari Senin sampai Sabtu.</x-kampus.kosong>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] items-start gap-antar max-lg:grid-cols-1 max-lg:gap-13.75">
            <section>
                <h2>{{ $availableRooms->count() }} ruangan kosong</h2>
                <p class="mb-3.25 text-redup tabular-nums">{{ $tanggal->translatedFormat('l, j F') }}, {{ $rentang }}</p>

                @forelse ($availableRooms as $ruangan)
                    <x-kampus.baris
                        class="aria-[current=true]:bg-kabut"
                        :judul="$ruangan->nama"
                        :keterangan="$ruangan->nama_jenis.', '.$ruangan->kapasitas.' orang'"
                        :href="$urlRuang($ruangan->id)"
                        :aria-current="$ruangan->is($focusedRoom) ? 'true' : null"
                        data-tetap
                    >
                        <x-slot:kotak>
                            <x-kampus.gambar-ruang class="h-13.75 rounded-13" :lab="$ruangan->jenis === 'laboratorium'" />
                        </x-slot:kotak>
                        <x-kampus.ikon nama="kanan" class="size-5.25 text-redup max-md:hidden" />
                    </x-kampus.baris>
                @empty
                    <p>Tidak ada yang kosong sepanjang waktu itu. Coba geser jamnya atau kurangi saringannya.</p>
                @endforelse

                @if ($tanggal->isSaturday())
                    <p class="mt-3.25 text-redup">Sabtu hanya laboratorium yang bisa dipakai.</p>
                @endif
            </section>

            @if ($focusedRoom)
                <section class="scroll-mt-5.25" @if ($terpilih) data-sorot @endif>
                    <div class="mb-5.25 flex flex-wrap items-center justify-between gap-3.25">
                        <div>
                            <h2>{{ $focusedRoom->nama }}</h2>
                            <p class="text-redup">Pemakaian {{ $tanggal->translatedFormat('l, j F') }}</p>
                            <x-kampus.tanda-ruang class="mt-1.25" :status="$statusTerpilih">pukul {{ $rentang }}</x-kampus.tanda-ruang>
                        </div>
                        @if (! $admin && $bisaDipakai)
                            <x-kampus.tombol class="tabular-nums max-md:w-full" :href="$urlPinjam()">Pinjam {{ $rentang }}</x-kampus.tombol>
                        @endif
                    </div>

                    <ol class="grid gap-2">
                        @foreach ($timelineSlots as $slot)
                            <x-jadwal.slot :slot-waktu="$slot">
                                @if (! $admin && $slot['status'] === 'kosong')
                                    <x-kampus.taut :href="$urlPinjam(['jam_mulai' => str_replace('.', ':', $slot['jam_mulai']), 'jam_selesai' => str_replace('.', ':', $slot['jam_selesai'])])">Pinjam</x-kampus.taut>
                                @endif
                            </x-jadwal.slot>
                        @endforeach
                    </ol>

                    <div class="mt-3.25 flex flex-wrap gap-x-5.25">
                        <x-kampus.taut :href="route($jadwalSeminggu, ['view' => 'mingguan', 'tanggal' => $selectedDate, 'ruangan_id' => $focusedRoom->id])">Lihat jadwal seminggu</x-kampus.taut>
                        <x-kampus.taut :href="route($rincianRuangan, $focusedRoom)">{{ $admin ? 'Data ruangan' : 'Rincian ruangan' }}</x-kampus.taut>
                    </div>
                </section>
            @endif
        </div>
    @endif
@endsection
