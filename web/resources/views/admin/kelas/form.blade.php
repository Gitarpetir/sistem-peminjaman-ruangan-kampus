@extends('layouts.app')

@section('title', $kelas ? 'Ubah kelas' : 'Tambah kelas')

@php($terkunci = $kelas && $kelas->riwayat_terkait !== [])

@section('atas')
    <x-kampus.kembali :href="route('admin.kelas.index', array_filter(['semester_id' => $kelas?->semester_id]))">Semua kelas</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $kelas ? 'Ubah kelas' : 'Tambah kelas' }}</h1>
        <p class="mt-3.25 text-lavender">{{ $kelas ? $kelas->mataKuliah->nama.', '.$kelas->nama : 'Satu kelas untuk satu mata kuliah pada satu semester.' }}</p>
    </div>
@endsection

@section('content')
    <x-kampus.belah>
        <form class="grid gap-5.25" method="POST" action="{{ $kelas ? route('admin.kelas.update', $kelas) : route('admin.kelas.store') }}">
            @csrf
            @if ($kelas)
                @method('PUT')
            @endif

            @if ($terkunci)
                <p class="text-redup">Semester dan mata kuliahnya tidak bisa diganti karena kelas ini sudah punya riwayat {{ implode(', ', $kelas->riwayat_terkait) }}.</p>
                <input type="hidden" name="semester_id" value="{{ $kelas->semester_id }}">
                <input type="hidden" name="mata_kuliah_id" value="{{ $kelas->mata_kuliah_id }}">
            @else
                <div class="grid gap-2">
                    <span class="font-semibold">Mata kuliah</span>
                    <x-kampus.pemilih label="Mata kuliah" nama="mata_kuliah_id" :kini="old('mata_kuliah_id', $kelas?->mata_kuliah_id)" :pilihan="[
                        ['nilai' => '', 'teks' => 'Pilih mata kuliah'],
                        ...$mataKuliahs->sortBy('nama')->map(fn ($mataKuliah) => ['nilai' => $mataKuliah->id, 'teks' => $mataKuliah->nama, 'keterangan' => $mataKuliah->kode]),
                    ]" />
                    <x-kampus.salah nama="mata_kuliah_id" />
                </div>
                <div class="grid gap-2">
                    <span class="font-semibold">Semester</span>
                    <x-kampus.pemilih label="Semester" nama="semester_id" :kini="old('semester_id', $kelas?->semester_id ?? $defaultSemesterId)" :pilihan="[
                        ['nilai' => '', 'teks' => 'Pilih semester'],
                        ...$semesters->map(fn ($semester) => ['nilai' => $semester->id, 'teks' => $semester->nama, 'keterangan' => $semester->aktif ? 'Aktif' : null]),
                    ]" />
                    <x-kampus.salah nama="semester_id" />
                </div>
            @endif

            <x-kampus.isian-teks nama="nama" label="Nama kelas" :nilai="$kelas?->nama" petunjuk="Misalnya Reguler atau Paralel 1." maxlength="30" list="nama-kelas" required />
            <datalist id="nama-kelas">
                @foreach (['Reguler', 'Paralel 1', 'Paralel 2', 'Paralel 3', 'Paralel 4'] as $namaKelas)
                    <option value="{{ $namaKelas }}"></option>
                @endforeach
            </datalist>

            <div class="flex flex-wrap gap-2 max-md:grid">
                <x-kampus.tombol>{{ $kelas ? 'Simpan perubahan' : 'Simpan kelas' }}</x-kampus.tombol>
                @if ($kelas && ! $terkunci)
                    <x-kampus.tombol type="button" jenis="polos" data-buka="hapus-kelas">Hapus kelas</x-kampus.tombol>
                @endif
            </div>
        </form>
        <x-slot:samping>
            <x-kampus.panel class="max-md:hidden" judul="Kelas yang dibuka">
                <x-slot:kepala>
                    <p class="mt-3.25 font-judul text-bagian leading-[1.2] font-semibold text-kuning wrap-anywhere"><x-kampus.cermin nama="nama" kosong="Nama kelas">{{ old('nama', $kelas?->nama) }}</x-kampus.cermin></p>
                </x-slot:kepala>
                <div class="wrap-anywhere">
                    <p class="font-judul text-bagian leading-[1.2] font-semibold"><x-kampus.cermin :nama="$terkunci ? null : 'mata_kuliah_id'" kosong="Mata kuliah">{{ $kelas?->mataKuliah->nama }}</x-kampus.cermin></p>
                    <p class="mt-2 text-lavender"><x-kampus.cermin :nama="$terkunci ? null : 'semester_id'" kosong="Semester">{{ $kelas?->semester->nama }}</x-kampus.cermin></p>
                </div>
            </x-kampus.panel>
        </x-slot:samping>
    </x-kampus.belah>
@endsection

@if ($kelas && ! $terkunci)
    @push('modals')
        <x-kampus.lembar id="hapus-kelas" judul="Hapus kelas ini?">
            <p>{{ $kelas->mataKuliah->nama }}, {{ $kelas->nama }} belum punya jadwal maupun PJ, jadi aman untuk dihapus.</p>
            <form class="grid gap-2" method="POST" action="{{ route('admin.kelas.destroy', $kelas) }}">
                @csrf
                @method('DELETE')
                <x-kampus.tombol jenis="gelap">Ya, hapus kelas</x-kampus.tombol>
                <x-kampus.tombol type="button" jenis="polos" data-tutup>Batal</x-kampus.tombol>
            </form>
        </x-kampus.lembar>
    @endpush
@endif
