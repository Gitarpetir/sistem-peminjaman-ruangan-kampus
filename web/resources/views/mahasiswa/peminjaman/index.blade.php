@extends('layouts.app')

@section('title', 'Peminjaman Ruangan Saya')
@section('header', 'Peminjaman Ruangan Saya')
@section('subheader', 'Pantau status pengajuan dan lakukan pembatalan mandiri sebelum jam mulai (WITA)')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $peminjamans = collect($peminjamans ?? []);
    $filterStatus = request('status', '');
    $filterQ = request('q', '');

    $indexUrl = Route::has('mahasiswa.peminjaman.index') ? route('mahasiswa.peminjaman.index') : url('/mahasiswa/peminjaman');
    $createUrl = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : url('/mahasiswa/peminjaman/baru');
    $ketersediaanUrl = Route::has('mahasiswa.ketersediaan.index') ? route('mahasiswa.ketersediaan.index') : url('/mahasiswa/ketersediaan');

    $nowWita = now('Asia/Makassar');
@endphp

@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="{{ $ketersediaanUrl }}" class="btn-secondary hidden sm:inline-flex">
            Cek Ketersediaan
        </a>
        <a href="{{ $createUrl }}" class="btn-primary">
            + Ajukan Peminjaman
        </a>
    </div>
@endsection

@section('content')
    <div class="space-y-5">
        {{-- Filter Status & Pencarian --}}
        <section class="card p-4 sm:p-5" aria-label="Filter daftar peminjaman">
            <form method="GET" action="{{ $indexUrl }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label for="booking-q" class="form-label">Cari Ruangan atau Keperluan</label>
                    <input
                        id="booking-q"
                        name="q"
                        type="search"
                        value="{{ $filterQ }}"
                        placeholder="Contoh: A14, rapat proyek..."
                        class="form-input"
                    >
                </div>

                <div class="sm:col-span-4">
                    <label for="booking-status" class="form-label">Status Pengajuan</label>
                    <select id="booking-status" name="status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                        <option value="disetujui" @selected($filterStatus === 'disetujui')>Disetujui</option>
                        <option value="ditolak" @selected($filterStatus === 'ditolak')>Ditolak</option>
                        <option value="dibatalkan" @selected($filterStatus === 'dibatalkan')>Dibatalkan</option>
                        <option value="dialihkan" @selected($filterStatus === 'dialihkan')>Dialihkan</option>
                        <option value="selesai" @selected($filterStatus === 'selesai')>Selesai</option>
                    </select>
                </div>

                <div class="flex items-end gap-2 sm:col-span-3">
                    <button type="submit" class="btn-primary flex-1">Filter</button>
                    @if ($filterStatus !== '' || $filterQ !== '')
                        <a href="{{ $indexUrl }}" class="btn-secondary px-3">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Peminjaman Milik Mahasiswa --}}
        @if ($peminjamans->isNotEmpty())
            <section class="space-y-3" aria-label="Daftar peminjaman mahasiswa">
                @foreach ($peminjamans as $item)
                    @php
                        $id = data_get($item, 'id');
                        $ruanganNama = data_get($item, 'ruangan.nama', data_get($item, 'ruangan', '-'));
                        $tanggalRaw = (string) data_get($item, 'tanggal', '');
                        $jamMulaiRaw = (string) data_get($item, 'jam_mulai', '');
                        $jamSelesaiRaw = (string) data_get($item, 'jam_selesai', '');
                        $keperluan = (string) data_get($item, 'keperluan', '-');
                        $status = strtolower((string) data_get($item, 'status', 'menunggu'));
                        $alasanKeputusan = data_get($item, 'alasan_keputusan');
                        $dibatalkanOleh = data_get($item, 'dibatalkan_oleh_label', data_get($item, 'dibatalkanOleh.name'));
                        $suratStatus = data_get($item, 'verifikasiSurat.status', data_get($item, 'status_surat'));

                        try {
                            $tanggalCarbon = Carbon::parse($tanggalRaw, 'Asia/Makassar')->locale('id');
                            $tanggalLabel = $tanggalCarbon->translatedFormat('l, d F Y');
                            $mulaiDateTime = Carbon::parse("{$tanggalRaw} {$jamMulaiRaw}", 'Asia/Makassar');
                            $beforeStartTime = $nowWita->lt($mulaiDateTime);
                        } catch (\Throwable) {
                            $tanggalLabel = $tanggalRaw ?: '-';
                            $beforeStartTime = false;
                        }

                        // FR-09: Pembatalan mandiri hanya sebelum jam mulai untuk status Menunggu / Disetujui
                        $canCancel = data_get($item, 'can_cancel');
                        if ($canCancel === null) {
                            $canCancel = in_array($status, ['menunggu', 'disetujui'], true) && $beforeStartTime;
                        }

                        $cancelUrl = Route::has('mahasiswa.peminjaman.batal')
                            ? route('mahasiswa.peminjaman.batal', $id)
                            : url("/mahasiswa/peminjaman/{$id}/batal");

                        $jamLabel = trim(str_replace(':', '.', substr($jamMulaiRaw, 0, 5)) . '–' . str_replace(':', '.', substr($jamSelesaiRaw, 0, 5))) . ' WITA';
                    @endphp

                    <article class="card p-5">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-[#14274e]">{{ $ruanganNama }}</h2>
                                    <x-status-badge :status="$status" size="xs" />

                                    @if ($suratStatus === 'terverifikasi')
                                        <x-status-badge status="terverifikasi" size="xs" />
                                    @endif
                                </div>

                                <p class="text-xs font-semibold text-slate-700">
                                    {{ $tanggalLabel }} · {{ $jamLabel }}
                                </p>

                                <p class="text-sm leading-relaxed text-slate-600">
                                    <span class="font-medium text-slate-800">Keperluan:</span> {{ $keperluan }}
                                </p>

                                {{-- Alasan / Keterangan Status (FR-10, FR-12) --}}
                                @if ($status === 'ditolak' && $alasanKeputusan)
                                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-900">
                                        <span class="font-bold">Alasan Penolakan Admin:</span> {{ $alasanKeputusan }}
                                    </div>
                                @elseif ($status === 'dibatalkan')
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-700">
                                        <span class="font-bold">Dibatalkan oleh:</span> {{ $dibatalkanOleh ?: 'Pemohon' }}
                                        @if ($alasanKeputusan)
                                            — <span class="font-semibold">Alasan:</span> {{ $alasanKeputusan }}
                                        @endif
                                    </div>
                                @elseif ($status === 'dialihkan')
                                    <div class="rounded-lg border border-orange-200 bg-orange-50 px-3.5 py-2.5 text-xs text-orange-950">
                                        <span class="font-bold">Dialihkan untuk Perkuliahan/Praktikum:</span>
                                        Ruangan diambil alih oleh PJ mata kuliah untuk keperluan kelas. Silakan pilih ruangan atau waktu lain bila masih diperlukan.
                                    </div>
                                @elseif ($status === 'menunggu')
                                    <p class="text-[11px] text-amber-800">
                                        Menunggu keputusan Admin Prodi. Slot waktu belum terkunci hingga pengajuan disetujui.
                                    </p>
                                @endif
                            </div>

                            {{-- Aksi Pembatalan Mandiri (FR-09) --}}
                            <div class="flex shrink-0 items-center gap-2 sm:flex-col sm:items-end">
                                @if ($canCancel)
                                    <button
                                        type="button"
                                        data-cancel-booking-trigger
                                        data-cancel-url="{{ $cancelUrl }}"
                                        data-cancel-room="{{ $ruanganNama }}"
                                        data-cancel-schedule="{{ $tanggalLabel }} · {{ $jamLabel }}"
                                        data-cancel-approved="{{ $status === 'disetujui' ? '1' : '0' }}"
                                        class="btn-danger px-3.5 py-2 text-xs"
                                    >
                                        Batalkan
                                    </button>
                                @elseif (in_array($status, ['menunggu', 'disetujui'], true))
                                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-medium text-slate-500">
                                        Pembatalan ditutup (jam mulai tiba)
                                    </span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="card px-6 py-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef4fc] text-[#275dad]" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-bold text-[#14274e]">Belum ada pengajuan peminjaman</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Cari ruangan kosong terlebih dahulu atau langsung ajukan peminjaman ruangan baru.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <a href="{{ $ketersediaanUrl }}" class="btn-secondary">Cek Ketersediaan</a>
                    <a href="{{ $createUrl }}" class="btn-primary">+ Ajukan Peminjaman</a>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('modals')
    {{-- Modal Konfirmasi Pembatalan Mandiri (FR-09) --}}
    <div
        id="cancel-booking-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="cancel-booking-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="p-6">
                <h3 id="cancel-booking-title" class="text-base font-bold text-[#14274e]">
                    Batalkan Peminjaman Ruangan?
                </h3>
                <p id="cancel-booking-summary" class="mt-2 rounded-lg bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-700"></p>
                <p id="cancel-booking-note" class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Status pengajuan akan berubah menjadi <strong>Dibatalkan</strong>.
                </p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="btn-secondary">Kembali</button>
                <form id="cancel-booking-form" method="POST" action="#">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-danger w-full sm:w-auto">Ya, Batalkan Peminjaman</button>
                </form>
            </div>
        </div>
    </div>
@endpush
