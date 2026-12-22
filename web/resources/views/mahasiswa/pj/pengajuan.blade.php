@extends('layouts.app')

@section('title', 'Pengajuan PJ Mata Kuliah')
@section('header', 'Pengajuan PJ Mata Kuliah')
@section('subheader', 'Ajukan diri menjadi Penanggung Jawab kelas terbuka pada semester aktif (FR-01)')

@php
    use Illuminate\Support\Facades\Route;

    $semesterAktif = $semesterAktif ?? null;
    $kelasTerbuka = collect($kelasTerbuka ?? []);
    $pengajuanSaya = collect($pengajuanSaya ?? []);
    $filterQ = request('q', '');

    $indexUrl = Route::has('mahasiswa.pj.pengajuan.index')
        ? route('mahasiswa.pj.pengajuan.index')
        : url('/mahasiswa/pengajuan-pj');
    $kontakAdminUrl = Route::has('mahasiswa.kontak-admin.index')
        ? route('mahasiswa.kontak-admin.index')
        : url('/mahasiswa/kontak-admin');

    $semesterLabel = $semesterAktif
        ? trim((string) data_get($semesterAktif, 'tahun_akademik') . ' · Semester ' . ucfirst((string) data_get($semesterAktif, 'jenis')))
        : 'Semester Aktif';
@endphp

@section('header-actions')
    <a href="{{ $kontakAdminUrl }}" class="btn-secondary">
        Laporkan Penugasan Keliru
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Banner Info Aturan PJ (FR-01 & FR-05) --}}
        <section class="rounded-xl border border-blue-200/70 bg-[#eaf1fb] px-5 py-4 text-xs text-slate-700">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-bold text-[#14274e]">Penugasan PJ · {{ $semesterLabel }}</p>
                    <p class="mt-0.5 leading-relaxed text-slate-600">
                        Satu mahasiswa boleh memegang beberapa kelas. Setiap kelas hanya memiliki <strong>satu PJ aktif per semester</strong> yang otomatis mengelola <strong>kuliah dan praktikum</strong> kelas tersebut.
                    </p>
                </div>
                <span class="shrink-0 rounded-lg bg-[#14274e] px-3 py-1.5 text-center text-[11px] font-semibold text-white">
                    {{ $kelasTerbuka->count() }} Kelas Terbuka
                </span>
            </div>
        </section>

        {{-- Bagian 1: Daftar Kelas Terbuka (Belum Memiliki PJ) --}}
        <section class="card overflow-hidden" aria-label="Daftar kelas terbuka untuk pengajuan PJ">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-sm font-bold text-[#14274e] sm:text-base">Kelas Terbuka (Belum Memiliki PJ)</h2>
                    <p class="text-xs text-slate-500">Pilih kelas atau paralel yang belum memiliki PJ aktif, lalu klik Ajukan Diri.</p>
                </div>

                <form method="GET" action="{{ $indexUrl }}" class="flex w-full gap-2 sm:w-80">
                    <input
                        name="q"
                        type="search"
                        value="{{ $filterQ }}"
                        placeholder="Cari kode atau mata kuliah..."
                        class="form-input py-2 text-xs"
                    >
                    <button type="submit" class="btn-primary px-3.5 py-2 text-xs">Cari</button>
                </form>
            </div>

            @if ($kelasTerbuka->isNotEmpty())
                <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($kelasTerbuka as $kelas)
                        @php
                            $kelasId = data_get($kelas, 'id');
                            $mkKode = data_get($kelas, 'mataKuliah.kode', data_get($kelas, 'kode_mk', ''));
                            $mkNama = data_get($kelas, 'mataKuliah.nama', data_get($kelas, 'nama_mk', 'Mata Kuliah'));
                            $mkSks = data_get($kelas, 'mataKuliah.sks', data_get($kelas, 'sks'));
                            $kelasNama = data_get($kelas, 'nama', 'Reguler');
                            $sudahDiajukan = (bool) data_get($kelas, 'sudah_diajukan', false);

                            $ajukanUrl = Route::has('mahasiswa.pj.ajukan')
                                ? route('mahasiswa.pj.ajukan', $kelasId)
                                : url("/mahasiswa/kelas/{$kelasId}/pengajuan-pj");
                        @endphp

                        <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 transition hover:border-[#275dad]/50">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="rounded-md bg-[#eef4fc] px-2 py-0.5 text-[11px] font-bold text-[#14274e]">
                                        {{ $mkKode ?: 'MK TI' }}
                                    </span>
                                    @if ($mkSks)
                                        <span class="text-xs font-semibold text-slate-500">{{ $mkSks }} SKS</span>
                                    @endif
                                </div>

                                <h3 class="mt-2 text-sm font-bold text-[#14274e]">{{ $mkNama }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-slate-600">
                                    Kelas: <span class="font-semibold text-slate-800">{{ $kelasNama }}</span>
                                </p>
                            </div>

                            <div class="mt-4 border-t border-slate-100 pt-3">
                                @if ($sudahDiajukan)
                                    <div class="flex items-center justify-between">
                                        <x-status-badge status="menunggu" label="Sudah Diajukan" size="xs" />
                                        <span class="text-[11px] text-slate-500">Menunggu admin</span>
                                    </div>
                                @else
                                    <form method="POST" action="{{ $ajukanUrl }}">
                                        @csrf
                                        <button type="submit" class="btn-primary w-full py-2 text-xs">
                                            Ajukan Diri sebagai PJ
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-bold text-[#14274e]">Tidak ada kelas terbuka saat ini</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Semua kelas pada semester aktif sudah memiliki PJ aktif atau belum dibuka oleh Admin Prodi.
                    </p>
                </div>
            @endif
        </section>

        {{-- Bagian 2: Daftar Pengajuan PJ Milik Sendiri (FR-01) --}}
        <section class="card overflow-hidden" aria-label="Riwayat pengajuan PJ saya">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-[#14274e] sm:text-base">Pengajuan PJ Saya ({{ $pengajuanSaya->count() }})</h2>
                <p class="text-xs text-slate-500">Selama masih berstatus Menunggu, Anda dapat membatalkan pengajuan kapan saja.</p>
            </div>

            @if ($pengajuanSaya->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($pengajuanSaya as $pengajuan)
                        @php
                            $pId = data_get($pengajuan, 'id');
                            $mkKode = data_get($pengajuan, 'kelas.mataKuliah.kode', data_get($pengajuan, 'kode_mk', ''));
                            $mkNama = data_get($pengajuan, 'kelas.mataKuliah.nama', data_get($pengajuan, 'nama_mk', 'Mata Kuliah'));
                            $kelasNama = data_get($pengajuan, 'kelas.nama', data_get($pengajuan, 'kelas_nama', 'Reguler'));
                            $status = strtolower((string) data_get($pengajuan, 'status', 'menunggu'));
                            $alasan = data_get($pengajuan, 'alasan');
                            $waktu = data_get($pengajuan, 'waktu_label', data_get($pengajuan, 'created_at'));

                            $batalkanUrl = Route::has('mahasiswa.pj.batalkan')
                                ? route('mahasiswa.pj.batalkan', $pId)
                                : url("/mahasiswa/pengajuan-pj/{$pId}/batalkan");
                        @endphp

                        <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-[#14274e]">
                                        {{ $mkKode ? "{$mkKode} — " : '' }}{{ $mkNama }}
                                    </p>
                                    <x-status-badge :status="$status" size="xs" />
                                </div>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    Kelas {{ $kelasNama }}
                                    @if ($waktu)
                                        · Diajukan {{ $waktu }}
                                    @endif
                                </p>
                                @if ($alasan)
                                    <p class="mt-1.5 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                                        <span class="font-semibold">Keterangan:</span> {{ $alasan }}
                                    </p>
                                @endif
                            </div>

                            @if ($status === 'menunggu')
                                <form method="POST" action="{{ $batalkanUrl }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="btn-danger px-3.5 py-2 text-xs">
                                        Batalkan Pengajuan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-10 text-center text-xs text-slate-500">
                    Anda belum pernah mengajukan diri sebagai PJ pada semester ini.
                </div>
            @endif
        </section>
    </div>
@endsection
