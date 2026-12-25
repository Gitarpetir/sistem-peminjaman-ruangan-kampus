@extends('layouts.app')

@section('title', $ruangan ? "Ubah {$ruangan->nama}" : 'Tambah ruangan')

@php
    $fasilitasTerpilih = array_map('intval', Arr::wrap(old('fasilitas', old('nama') === null ? $ruangan?->fasilitas->modelKeys() ?? [] : [])));
    $fasilitasBaru = array_filter(Arr::wrap(old('fasilitas_baru')), is_string(...));
    $galatFasilitas = collect($errors->get('fasilitas*'))->flatten()->first();
@endphp

@section('atas')
    <x-kampus.kembali :href="route('admin.ruangan.index')">Semua ruangan</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $ruangan?->nama ?? 'Tambah ruangan' }}</h1>
        <p class="mt-3.25 text-lavender">{{ $ruangan ? 'Perbarui data ruangan ini.' : 'Ruangan baru langsung aktif setelah disimpan.' }}</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah class="group/ruang">
        <form class="grid gap-8.5" method="POST" action="{{ $ruangan ? route('admin.ruangan.update', $ruangan) : route('admin.ruangan.store') }}">
            @csrf
            @if ($ruangan)
                @method('PUT')
            @endif

            <x-kampus.pilih-satu nama="jenis" label="Jenis" :pilihan="App\Models\Ruangan::JENIS" :kini="$ruangan?->jenis ?? 'kelas'" />

            <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] gap-5.25 max-laptop:grid-cols-1">
                <x-kampus.isian-teks nama="nama" label="Nama" :nilai="$ruangan?->nama" petunjuk="Tulis nama lengkap untuk laboratorium." maxlength="100" required />
                <x-kampus.isian-teks nama="kode" label="Kode" :nilai="$ruangan?->kode" petunjuk="Boleh kosong." maxlength="20" />
            </div>

            <div class="grid grid-cols-2 gap-5.25 max-xs:grid-cols-1">
                <x-kampus.isian-teks nama="kapasitas" label="Kapasitas (orang)" :nilai="$ruangan?->kapasitas" type="number" inputmode="numeric" min="1" max="65535" required />
                <x-kampus.isian-teks nama="jumlah_komputer" label="Komputer (unit)" :nilai="$ruangan?->jumlah_komputer ?? 0" type="number" inputmode="numeric" min="0" max="65535" required />
            </div>

            <fieldset data-fasilitas>
                <legend class="font-semibold">Fasilitas lain</legend>
                <div class="grid grid-cols-2 gap-x-8.5 max-laptop:grid-cols-1" data-fasilitas-daftar>
                    @foreach ($daftarFasilitas as $fasilitas)
                        <x-kampus.centang name="fasilitas[]" :value="$fasilitas->id" :checked="in_array($fasilitas->id, $fasilitasTerpilih, true)">{{ $fasilitas->nama }}</x-kampus.centang>
                    @endforeach
                    @foreach ($fasilitasBaru as $namaBaru)
                        <x-kampus.centang name="fasilitas_baru[]" :value="$namaBaru" checked>{{ $namaBaru }}</x-kampus.centang>
                    @endforeach
                </div>
                <div class="mt-5.25 flex gap-2">
                    <x-kampus.masukan nama="fasilitas-lain" class="min-w-0 flex-1" maxlength="80" autocomplete="off" placeholder="Fasilitas yang belum ada" aria-label="Nama fasilitas baru" data-fasilitas-nama />
                    <x-kampus.tombol type="button" jenis="polos" data-fasilitas-tambah>Tambah</x-kampus.tombol>
                </div>
                @if ($galatFasilitas)
                    <small class="mt-2 block text-kecil font-medium text-merah">{{ $galatFasilitas }}</small>
                @endif
                <template>
                    <x-kampus.centang name="fasilitas_baru[]" checked><span></span></x-kampus.centang>
                </template>
            </fieldset>

            <x-kampus.tombol class="justify-self-start max-md:w-full">{{ $ruangan ? 'Simpan perubahan' : 'Tambah ruangan' }}</x-kampus.tombol>
        </form>

        <x-slot:samping>
            <aside @class(['sticky top-5.25 grid gap-5.25 rounded-34 bg-kabut p-8.5 max-lg:static md:max-lg:grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] md:max-lg:items-center max-md:p-5.25', 'max-md:hidden' => ! $ruangan])>
                @foreach (['kelas' => 'group-has-[[value=laboratorium]:checked]/ruang:hidden', 'laboratorium' => 'hidden group-has-[[value=laboratorium]:checked]/ruang:block'] as $jenis => $tampil)
                    <x-kampus.gambar-ruang class="aspect-[1.618] rounded-21 {{ $tampil }}" :lab="$jenis === 'laboratorium'" :padam="$ruangan && ! $ruangan->is_aktif" />
                @endforeach
                <div class="grid gap-5.25">
                    <div class="wrap-anywhere">
                        <h2 class="text-bagian"><x-kampus.cermin nama="nama" kosong="Nama ruangan">{{ old('nama', $ruangan?->nama) }}</x-kampus.cermin></h2>
                        <p class="mt-1.25 text-redup"><x-kampus.cermin nama="kapasitas" kosong="0">{{ old('kapasitas', $ruangan?->kapasitas) }}</x-kampus.cermin> orang, <x-kampus.cermin nama="jumlah_komputer" kosong="0">{{ old('jumlah_komputer', $ruangan?->jumlah_komputer) }}</x-kampus.cermin> komputer</p>
                    </div>
                    @if ($ruangan)
                        <div>
                            <x-kampus.status :nama="$ruangan->is_aktif ? 'Aktif' : 'Nonaktif'" />
                            <p class="mt-2 text-redup">{{ $ruangan->is_aktif ? 'Bisa dipakai untuk jadwal dan peminjaman.' : 'Belum menerima jadwal atau peminjaman baru.' }}</p>
                        </div>
                        @if ($ruangan->is_aktif)
                            <div class="grid gap-2">
                                <x-kampus.tombol jenis="polos" class="bg-white" :href="route('admin.ketersediaan.index', ['ruangan_id' => $ruangan->id])">Cek ketersediaan</x-kampus.tombol>
                                <x-kampus.tombol jenis="polos" class="bg-white" :href="route('admin.ruangan.konfirmasi-nonaktif', $ruangan)">Nonaktifkan ruangan</x-kampus.tombol>
                            </div>
                        @else
                            <form method="POST" action="{{ route('admin.ruangan.status', $ruangan) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_aktif" value="1">
                                <x-kampus.tombol class="w-full">Aktifkan ruangan</x-kampus.tombol>
                            </form>
                        @endif
                    @endif
                </div>
            </aside>
        </x-slot:samping>
    </x-kampus.belah>
@endsection
