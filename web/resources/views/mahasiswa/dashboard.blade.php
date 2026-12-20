@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard')

@php
    use Illuminate\Support\Facades\Route;

    $userName = auth()->user()?->name ?? ($previewUserName ?? 'Mahasiswa');
    $totalRuangan = $stats['total_ruangan'] ?? 8;
    $menungguCount = $stats['menunggu'] ?? 0;
    $disetujuiCount = $stats['disetujui'] ?? 0;
    $ditolakCount = $stats['ditolak'] ?? 0;

    $jadwalHariIni = collect($jadwalHariIni ?? []);
    $pengajuanTerbaru = collect($pengajuanTerbaru ?? []);

    $ruanganUrl = Route::has('mahasiswa.ruangan.index') ? route('mahasiswa.ruangan.index') : url('/mahasiswa/ruangan');
    $jadwalUrl = Route::has('mahasiswa.jadwal.index') ? route('mahasiswa.jadwal.index') : url('/mahasiswa/jadwal');
    $peminjamanUrl = Route::has('mahasiswa.peminjaman.index') ? route('mahasiswa.peminjaman.index') : url('/mahasiswa/peminjaman');
@endphp

@section('content')
    <div class="space-y-6">
        {{-- Banner Selamat Datang sesuai Gambar 8 --}}
        <section class="flex flex-col justify-between gap-4 rounded-xl border border-blue-200/70 bg-[#eaf1fb] p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-[#14274e] sm:text-2xl">
                    Selamat Datang, {{ $userName }}!
                </h2>
                <p class="mt-1 text-sm text-slate-600">
                    Sistem Informasi Pengelolaan dan Peminjaman Ruangan S1 Teknologi Informasi FT ULM
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ $ruanganUrl }}" class="btn-secondary">
                    Daftar Ruangan
                </a>
                <a href="{{ $peminjamanUrl }}" class="btn-primary">
                    + Ajukan Peminjaman
                </a>
            </div>
        </section>

        {{-- 4 Kartu Ringkasan Statistik sesuai Gambar 8 --}}
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan statistik">
            <div class="card p-4 sm:p-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#eef4fc] text-[#275dad]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </div>
                <p class="mt-3 text-xs font-medium text-slate-500">Total Ruangan</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#14274e] sm:text-xl">{{ $totalRuangan }} Ruangan</p>
            </div>

            <div class="card p-4 sm:p-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <p class="mt-3 text-xs font-medium text-slate-500">Pengajuan Menunggu</p>
                <p class="mt-0.5 text-lg font-extrabold text-amber-600 sm:text-xl">{{ $menungguCount }} Pengajuan</p>
            </div>

            <div class="card p-4 sm:p-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <p class="mt-3 text-xs font-medium text-slate-500">Pengajuan Disetujui</p>
                <p class="mt-0.5 text-lg font-extrabold text-emerald-600 sm:text-xl">{{ $disetujuiCount }} Pengajuan</p>
            </div>

            <div class="card p-4 sm:p-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <p class="mt-3 text-xs font-medium text-slate-500">Pengajuan Ditolak</p>
                <p class="mt-0.5 text-lg font-extrabold text-rose-600 sm:text-xl">{{ $ditolakCount }} Pengajuan</p>
            </div>
        </section>

        {{-- 2 Kolom Utama: Jadwal Hari Ini & Daftar Pengajuan Terbaru (Gambar 8) --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            {{-- Jadwal & Penggunaan Ruangan Hari Ini --}}
            <div class="card flex flex-col">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-[#14274e] sm:text-base">Jadwal &amp; Penggunaan Ruangan Hari Ini</h3>
                        <p class="text-xs text-slate-500">Seluruh ruangan TI dalam WITA</p>
                    </div>
                    <a href="{{ $jadwalUrl }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                        Lihat Kalender
                    </a>
                </div>

                <div class="divide-y divide-slate-100 px-5 py-2">
                    @forelse ($jadwalHariIni as $item)
                        @php
                            $jenis = data_get($item, 'jenis', 'kuliah');
                            $dotClass = match ($jenis) {
                                'praktikum' => 'bg-purple-600',
                                'perubahan_sementara' => 'bg-orange-500',
                                'peminjaman' => 'bg-amber-500',
                                default => 'bg-blue-600',
                            };
                        @endphp
                        <div class="flex items-start gap-3 py-3.5">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
                            <div class="w-28 shrink-0 text-xs font-semibold text-slate-700">
                                {{ data_get($item, 'jam') }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ data_get($item, 'ruangan') }}</p>
                                    <x-status-badge :status="$jenis" size="xs" />
                                </div>
                                <p class="mt-0.5 text-xs text-slate-600">{{ data_get($item, 'keterangan') }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center">
                            <p class="text-sm font-medium text-slate-700">Belum ada jadwal tercatat hari ini</p>
                            <p class="mt-1 text-xs text-slate-500">Buka kalender untuk memeriksa jadwal pada tanggal lainnya.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Daftar Pengajuan Terbaru --}}
            <div class="card flex flex-col">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-[#14274e] sm:text-base">Daftar Pengajuan Terbaru</h3>
                        <p class="text-xs text-slate-500">Status peminjaman ruangan Anda</p>
                    </div>
                    <a href="{{ $peminjamanUrl }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                        Kelola Pengajuan
                    </a>
                </div>

                <div class="overflow-x-auto">
                    @if ($pengajuanTerbaru->isNotEmpty())
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Ruangan</th>
                                    <th scope="col" class="px-4 py-3">Tanggal &amp; Jam</th>
                                    <th scope="col" class="px-5 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($pengajuanTerbaru as $pengajuan)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-5 py-3.5 font-semibold text-slate-900">
                                            {{ data_get($pengajuan, 'ruangan') }}
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-slate-600">
                                            <div>{{ data_get($pengajuan, 'tanggal') }}</div>
                                            @if (data_get($pengajuan, 'jam'))
                                                <div class="text-slate-400">{{ data_get($pengajuan, 'jam') }} WITA</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <x-status-badge :status="data_get($pengajuan, 'status', 'menunggu')" size="xs" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="px-5 py-10 text-center">
                            <p class="text-sm font-medium text-slate-700">Belum ada pengajuan peminjaman</p>
                            <p class="mt-1 text-xs text-slate-500">Gunakan menu Peminjaman Ruangan atau Cek Ketersediaan untuk mengajukan ruang kosong.</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
