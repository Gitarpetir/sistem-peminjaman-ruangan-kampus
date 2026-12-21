@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Route;

    $id = data_get($ruangan ?? null, 'id');
    $nama = data_get($ruangan ?? null, 'nama', 'Detail Ruangan');
    $kode = data_get($ruangan ?? null, 'kode');
    $jenis = data_get($ruangan ?? null, 'jenis', 'kelas');
    $kapasitas = (int) data_get($ruangan ?? null, 'kapasitas', 0);
    $jumlahKomputer = (int) data_get($ruangan ?? null, 'jumlah_komputer', 0);
    $isAktif = (bool) data_get($ruangan ?? null, 'is_aktif', true);
    $fasilitasList = collect(data_get($ruangan ?? null, 'fasilitas', []))
        ->map(fn ($f) => is_string($f) ? $f : data_get($f, 'nama'))
        ->filter()
        ->values();

    $jenisLabel = $jenis === 'laboratorium' ? 'Laboratorium' : 'Ruang Kelas';

    $indexUrl = Route::has('mahasiswa.ruangan.index') ? route('mahasiswa.ruangan.index') : url('/mahasiswa/ruangan');
    $jadwalUrl = (Route::has('mahasiswa.jadwal.index') ? route('mahasiswa.jadwal.index') : url('/mahasiswa/jadwal')) . '?ruangan_id=' . urlencode((string) $id);
    $ketersediaanUrl = (Route::has('mahasiswa.ketersediaan.index') ? route('mahasiswa.ketersediaan.index') : url('/mahasiswa/ketersediaan')) . '?ruangan_id=' . urlencode((string) $id);
    $peminjamanUrl = (Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : url('/mahasiswa/peminjaman')) . '?ruangan_id=' . urlencode((string) $id);
@endphp

@section('title', "Detail {$nama}")
@section('header', $nama)
@section('subheader', "{$jenisLabel} · Program Studi S1 Teknologi Informasi FT ULM")

@section('header-actions')
    <a href="{{ $indexUrl }}" class="btn-secondary">
        Kembali ke Daftar
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Kartu Ringkasan Ruangan --}}
        <section class="card p-6">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-start">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $jenis === 'laboratorium' ? 'bg-purple-50 text-purple-800 ring-1 ring-inset ring-purple-200' : 'bg-[#eef4fc] text-[#14274e] ring-1 ring-inset ring-blue-200' }}">
                            {{ $jenisLabel }}
                        </span>
                        <x-status-badge :status="$isAktif ? 'aktif' : 'nonaktif'" size="xs" />
                    </div>

                    <h2 class="mt-2.5 text-2xl font-extrabold text-[#14274e]">{{ $nama }}</h2>
                    @if ($kode && strcasecmp((string) $kode, (string) $nama) !== 0)
                        <p class="mt-0.5 text-sm text-slate-500">Kode Ruangan: <span class="font-semibold text-slate-700">{{ $kode }}</span></p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ $jadwalUrl }}" class="btn-secondary">
                        Lihat Jadwal
                    </a>
                    @if ($isAktif)
                        <a href="{{ $ketersediaanUrl }}" class="btn-secondary">
                            Cek Ketersediaan
                        </a>
                        <a href="{{ $peminjamanUrl }}" class="btn-primary">
                            + Ajukan Peminjaman
                        </a>
                    @endif
                </div>
            </div>

            {{-- Informasi Kapasitas, Komputer, dan Seluruh Fasilitas (FR-02) --}}
            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50 p-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Spesifikasi Ruang</h3>
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Jenis Ruangan</dt>
                            <dd class="font-semibold text-slate-900">{{ $jenisLabel }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200/70 pt-2.5">
                            <dt class="text-slate-500">Kapasitas</dt>
                            <dd class="font-semibold text-slate-900">{{ $kapasitas }} orang</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200/70 pt-2.5">
                            <dt class="text-slate-500">Jumlah Komputer</dt>
                            <dd class="font-semibold text-slate-900">
                                {{ $jumlahKomputer > 0 ? "{$jumlahKomputer} unit" : '0 unit (tidak tersedia)' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200/70 pt-2.5">
                            <dt class="text-slate-500">Status</dt>
                            <dd><x-status-badge :status="$isAktif ? 'aktif' : 'nonaktif'" size="xs" /></dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-white p-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Seluruh Fasilitas Tercatat</h3>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($jumlahKomputer > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#eef4fc] px-3 py-1.5 text-xs font-semibold text-[#14274e] ring-1 ring-inset ring-blue-200">
                                Komputer ({{ $jumlahKomputer }} unit · 1 per tempat duduk)
                            </span>
                        @endif

                        @forelse ($fasilitasList as $fas)
                            <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
                                {{ $fas }}
                            </span>
                        @empty
                            @if ($jumlahKomputer === 0)
                                <p class="text-sm text-slate-500">Belum ada daftar fasilitas tambahan yang tercatat.</p>
                            @endif
                        @endforelse
                    </div>

                    @if ($jenis === 'laboratorium' && $fasilitasList->isEmpty())
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">
                            Laboratorium dapat digunakan untuk semua mata kuliah maupun praktikum. Fasilitas selain komputer akan diperbarui oleh Admin Prodi bila sudah terkonfirmasi.
                        </p>
                    @endif
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-white p-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Jam Operasional (WITA)</h3>
                    <dl class="mt-3 space-y-2.5 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Senin – Jumat</dt>
                            <dd class="font-semibold text-emerald-700">06.00 – 18.00</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3 border-t border-slate-100 pt-2.5">
                            <dt class="text-slate-500">Sabtu</dt>
                            <dd class="text-right font-semibold {{ $jenis === 'laboratorium' ? 'text-emerald-700' : 'text-slate-600' }}">
                                @if ($jenis === 'laboratorium')
                                    06.00 – 18.00
                                @else
                                    Khusus mahasiswa magister
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-100 pt-2.5">
                            <dt class="text-slate-500">Minggu</dt>
                            <dd class="font-semibold text-slate-500">Tutup</dd>
                        </div>
                    </dl>

                    @if ($jenis === 'kelas')
                        <p class="mt-3 rounded-lg bg-slate-100 px-3 py-2 text-xs leading-relaxed text-slate-600">
                            Setiap Sabtu, ruang kelas diblokir otomatis untuk TI: <strong>“Ruangan digunakan untuk perkuliahan mahasiswa magister.”</strong>
                        </p>
                    @endif
                </div>
            </div>
        </section>

        @if (! $isAktif)
            <x-alert type="warning" title="Ruangan sedang nonaktif" :dismissible="false">
                Ruangan ini sedang dinonaktifkan oleh Admin Prodi dan belum dapat menerima pengajuan peminjaman maupun jadwal baru.
            </x-alert>
        @endif
    </div>
@endsection
