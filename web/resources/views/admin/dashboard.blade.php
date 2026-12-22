@extends('layouts.app')

@section('title', 'Dashboard Admin Prodi')
@section('header', 'Dashboard Admin Prodi')

@section('subheader', 'Ringkasan akun, penugasan PJ, dan peminjaman ruangan')

@section('content')
    <div class="space-y-6">
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan akun">
            @foreach ([
                ['Mahasiswa', $akun->mahasiswa, 'bg-[#eef4fc] text-[#275dad]', 'M12 3 2 8l10 5 10-5-10-5ZM6 10v6c4 3 8 3 12 0v-6M22 8v7'],
                ['Dosen', $akun->dosen, 'bg-[#eef4fc] text-[#275dad]', 'M12 6C9 4 5 4 2 5v14c3-1 7-1 10 1 3-2 7-2 10-1V5c-3-1-7-1-10 1ZM12 6v14'],
                ['Pengguna aktif', $akun->aktif, 'bg-emerald-50 text-emerald-600', 'M15 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM3 20a8 8 0 0 1 12-6m0 4 2 2 5-6'],
                ['Pengguna nonaktif', $akun->nonaktif, 'bg-rose-50 text-rose-600', 'M15 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM3 20a8 8 0 0 1 12-6m1 3h6'],
            ] as [$label, $jumlah, $warna, $ikon])
                <div class="card p-4 sm:p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg {{ $warna }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $ikon }}" />
                        </svg>
                    </div>
                    <p class="mt-3 text-xs font-medium text-slate-500">{{ $label }}</p>
                    <p class="mt-0.5 text-xl font-extrabold text-[#14274e]">{{ $jumlah }}</p>
                </div>
            @endforeach
        </section>

        <section class="grid gap-4 sm:grid-cols-2" aria-label="PJ semester aktif">
            <div class="rounded-xl border border-blue-200/70 bg-[#eaf1fb] p-5">
                <h2 class="text-sm font-semibold text-[#275dad]">PJ aktif</h2>
                <p class="mt-1 text-xl font-extrabold text-[#14274e]">{{ $pj->mahasiswa }} mahasiswa</p>
                <p class="mt-1 text-xs text-slate-600">{{ $pj->kelas }} kelas pada semester aktif</p>
            </div>
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-[#14274e]">Pengajuan PJ menunggu persetujuan</h2>
                <p class="mt-1 text-xl font-extrabold text-amber-600">{{ $totalMenunggu }}</p>
                <p class="mt-1 text-xs text-slate-600">Semester aktif</p>
            </div>
        </section>

        <div class="grid min-w-0 gap-5 xl:grid-cols-3">
            <section class="card min-w-0 xl:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-[#14274e]"><a class="hover:underline" href="{{ route('admin.pj.pengajuan', ['status' => 'menunggu']) }}">Pengajuan PJ terbaru →</a></h2>
                    <x-status-badge status="menunggu" />
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($pengajuanTerbaru as $pengajuan)
                        <li class="grid gap-2 break-words px-5 py-4 text-sm sm:grid-cols-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-[#14274e]">{{ $pengajuan->mahasiswa->name }}</p>
                                <p class="text-xs text-slate-500">NIM {{ $pengajuan->mahasiswa->username }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium text-slate-800">{{ $pengajuan->kelas->mataKuliah->nama }} · {{ $pengajuan->kelas->nama }}</p>
                                <p class="text-xs text-slate-500">{{ ucfirst($pengajuan->kelas->semester->jenis) }} {{ $pengajuan->kelas->semester->tahun_akademik }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="p-5 text-sm text-slate-500">Tidak ada pengajuan PJ yang menunggu persetujuan.</li>
                    @endforelse
                </ul>
            </section>

            <div class="min-w-0 space-y-5">
                <section class="card divide-y divide-slate-100">
                    @foreach (['Total ruangan' => $totalRuangan, 'Total pengajuan peminjaman' => $totalPeminjaman] as $label => $jumlah)
                        <div class="p-5">
                            <h2 class="text-sm font-semibold text-[#14274e]">{{ $label }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $jumlah ?? 'Data belum tersedia' }}</p>
                        </div>
                    @endforeach
                </section>
                <section class="card">
                    <h2 class="border-b border-slate-100 px-5 py-4 font-bold text-[#14274e]">Aktivitas terbaru</h2>
                    <ul class="divide-y divide-slate-100 text-sm text-slate-600">
                        @forelse ($aktivitas ?? [] as $item)
                            <li class="break-words px-5 py-3">
                                <p>{{ str($item->jenis_tindakan)->replace(['.', '_'], ' ')->ucfirst() }}</p>
                                <p class="text-xs text-slate-500">{{ $item->created_at }} WITA</p>
                            </li>
                        @empty
                            <li class="p-5">{{ $aktivitas === null ? 'Data belum tersedia' : 'Belum ada aktivitas.' }}</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
@endsection
