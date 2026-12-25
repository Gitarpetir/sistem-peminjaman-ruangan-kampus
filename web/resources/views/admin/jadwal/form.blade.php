@extends('layouts.app')

@section('title', $jadwal ? 'Ubah jadwal' : 'Tambah jadwal')

@php
    $isi = fn (string $kolom, mixed $awal = null) => old($kolom, $jadwal?->$kolom ?? $awal);
    $jamAwal = fn (string $kolom, string $awal) => substr((string) $isi($kolom, $awal), 0, 5);
    $kelasDipilih = $isi('kelas_id', request()->integer('kelas_id') ?: null);
    $jenisDipilih = $isi('jenis_kegiatan', 'kuliah');
    $ruanganDipilih = (int) $isi('ruangan_id');
    $semesterDipakai = $kelasList->pluck('semester_id')->unique()->count();
    $pilihanKelas = $kelasList->map(fn ($kelas) => [
        'nilai' => $kelas->id,
        'teks' => "{$kelas->mataKuliah->nama}, {$kelas->nama}",
        'keterangan' => $semesterDipakai > 1 ? $kelas->semester->nama : "{$kelas->mataKuliah->sks} SKS",
        'praktikum' => $kelas->mataKuliah->praktikum->map(fn ($praktikum) => ['nilai' => $praktikum->id, 'teks' => $praktikum->nama])->all(),
    ]);
    $pilihanPraktikum = [
        ['nilai' => '', 'teks' => 'Pilih praktikum'],
        ...$pilihanKelas->firstWhere('nilai', (int) $kelasDipilih)['praktikum'] ?? [],
    ];
    $bentrok = collect(session('bentrok'));
@endphp

@section('atas')
    <x-kampus.kembali :href="route('admin.jadwal.index')">Jadwal tetap</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>{{ $jadwal ? 'Ubah jadwal' : 'Tambah jadwal' }}</h1>
        <p class="mt-3.25 text-lavender">Jadwal ini berulang setiap minggu sampai akhir semester.</p>
    </div>
@endsection

@section('content')
    @if (! $jadwal && $pilihanKelas->isEmpty())
        <x-kampus.kosong judul="Belum ada kelas">
            <p>Tambahkan kelas untuk semester ini dulu, lalu susun jadwalnya.</p>
            <x-kampus.tombol class="mt-5.25" :href="route('admin.kelas.index')">Buka daftar kelas</x-kampus.tombol>
        </x-kampus.kosong>
    @else
        <div @class(['grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1', 'mt-8.5' => session('error')])>
            <form class="grid gap-8.5" method="POST" action="{{ $jadwal ? route('admin.jadwal.update', $jadwal) : route('admin.jadwal.store') }}" data-susun-jadwal="{{ route('admin.jadwal.pratinjau') }}">
                @csrf
                @if ($jadwal)
                    @method('PUT')
                    <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}" data-hanya-pratinjau>
                @endif

                @if ($bisaGantiKelas)
                    <div class="grid gap-2">
                        <span class="font-semibold">Kelas</span>
                        <x-kampus.pemilih label="Kelas" nama="kelas_id" :pilihan="[['nilai' => '', 'teks' => 'Pilih kelas'], ...$pilihanKelas]" :kini="$kelasDipilih" data-pilihan-kelas />
                        <x-kampus.salah nama="kelas_id" />
                    </div>
                    <x-kampus.pilih-satu nama="jenis_kegiatan" label="Jenis kegiatan" :pilihan="['kuliah' => 'Kuliah', 'praktikum' => 'Praktikum']" :kini="$jenisDipilih" />
                    <div class="grid gap-2" data-pilihan-praktikum @if ($jenisDipilih !== 'praktikum' || count($pilihanPraktikum) < 3) hidden @endif>
                        <span class="font-semibold">Praktikum</span>
                        <x-kampus.pemilih label="Praktikum" nama="mata_kuliah_id" :pilihan="$pilihanPraktikum" :kini="$isi('mata_kuliah_id')" />
                        <x-kampus.salah nama="mata_kuliah_id" />
                    </div>
                @else
                    <div>
                        <h2 class="text-sub">{{ $jadwal->mataKuliah->nama }}, {{ $jadwal->kelas->nama }}</h2>
                        <p class="mt-2 text-redup">{{ ucfirst($jadwal->jenis_kegiatan) }}. Kelasnya tidak bisa diganti karena sudah ada pertemuan yang berlangsung.</p>
                    </div>
                    @foreach (['kelas_id', 'jenis_kegiatan', 'mata_kuliah_id'] as $kolom)
                        <input type="hidden" name="{{ $kolom }}" value="{{ $jadwal->$kolom }}">
                    @endforeach
                @endif

                <div class="grid gap-2">
                    <div class="grid grid-cols-[1.618fr_1fr_1fr] gap-3.25 max-laptop:grid-cols-2">
                        <div class="grid content-start gap-2 max-laptop:col-span-full">
                            <span class="font-semibold">Hari</span>
                            <x-kampus.pemilih label="Hari" nama="hari" :pilihan="collect(App\Services\TemplateExcelJadwal::HARI)->map(fn ($nama, $hari) => ['nilai' => $hari, 'teks' => $nama, 'keterangan' => $hari === 6 ? 'Hanya lab' : null])->values()->all()" :kini="$isi('hari', 1)" />
                        </div>
                        <x-kampus.isian-jam nama="jam_mulai" label="Jam mulai" :kini="$jamAwal('jam_mulai', '08:00')" />
                        <x-kampus.isian-jam nama="jam_selesai" label="Jam selesai" :kini="$jamAwal('jam_selesai', '')" />
                    </div>
                    @foreach (['hari', 'jam_mulai', 'jam_selesai'] as $kolom)
                        <x-kampus.salah :nama="$kolom" />
                    @endforeach
                    <small class="text-kecil text-redup" data-keterangan-selesai>Jam selesai kuliah dihitung otomatis, 50 menit per SKS.</small>
                </div>

                <fieldset>
                    <legend class="mb-2 font-semibold">Ruangan</legend>
                    <div class="grid grid-cols-3 gap-2 max-laptop:grid-cols-2">
                        @foreach ($ruangans as $ruangan)
                            <label class="group grid cursor-pointer gap-0.5 rounded-21 border-2 border-transparent bg-kabut px-5.25 py-3.25 transition-colors duration-200 hover:bg-kabut-tua has-checked:border-biru has-checked:bg-white has-focus-visible:outline-3 has-focus-visible:outline-lila max-md:px-3.25" data-ruang="{{ $ruangan->id }}">
                                <input class="sr-only" type="radio" name="ruangan_id" value="{{ $ruangan->id }}" required @checked($ruangan->id === $ruanganDipilih)>
                                <b class="font-judul font-semibold">{{ $ruangan->nama_singkat }}</b>
                                <span class="text-kecil text-redup">{{ $ruangan->kapasitas }} orang</span>
                                <small class="min-h-5.25 text-kecil font-medium text-redup group-data-[status=Kosong]:text-hijau group-data-[status=Terisi]:text-merah" data-status-ruang></small>
                            </label>
                        @endforeach
                    </div>
                    <x-kampus.salah nama="ruangan_id" class="mt-2 block" />
                </fieldset>

                <div class="flex flex-wrap gap-2 max-md:grid">
                    <x-kampus.tombol>{{ $jadwal ? 'Simpan perubahan' : 'Simpan jadwal' }}</x-kampus.tombol>
                    @if ($jadwal)
                        <x-kampus.tombol type="button" jenis="polos" data-buka="hapus-jadwal">Hapus jadwal</x-kampus.tombol>
                    @endif
                </div>
            </form>

            <aside class="sticky top-5.25 grid gap-5.25 rounded-34 bg-kabut p-8.5 max-md:static max-md:-order-1 max-md:p-5.25" data-pratinjau aria-live="polite">
                @if ($bentrok->isNotEmpty())
                    <x-jadwal.daftar-bentrok :bentrok="$bentrok" />
                @else
                    <p class="text-redup">Pilih kelas, waktu, dan ruangan. Hasil pengecekan bentrok muncul di sini.</p>
                @endif
            </aside>
        </div>
    @endif
@endsection

@if ($jadwal)
    @push('modals')
        <x-kampus.lembar id="hapus-jadwal" judul="Hapus jadwal ini?">
            <p>Pertemuan {{ $jadwal->mataKuliah->nama }}, {{ $jadwal->kelas->nama }} yang belum berlangsung hilang dari kalender dan ruangannya bisa dipakai lagi. Riwayat pertemuan yang sudah berlangsung tetap ada.</p>
            <form class="grid gap-2" method="POST" action="{{ route('admin.jadwal.destroy', $jadwal) }}">
                @csrf
                @method('DELETE')
                <x-kampus.tombol jenis="gelap">Ya, hapus jadwal</x-kampus.tombol>
                <x-kampus.tombol type="button" jenis="polos" data-tutup>Batal</x-kampus.tombol>
            </form>
        </x-kampus.lembar>
    @endpush
@endif
