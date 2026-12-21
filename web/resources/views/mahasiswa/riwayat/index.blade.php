@extends('layouts.app')

@section('title', 'Status & Riwayat Aktivitas')
@section('header', 'Status & Riwayat Aktivitas')
@section('subheader', 'Catatan permanen seluruh peminjaman, pengajuan PJ, dan perubahan jadwal Anda (WITA)')

@php
    use Illuminate\Support\Facades\Route;

    $riwayats = collect($riwayats ?? []);
    $ruangans = collect($ruangans ?? []);
    $semesters = collect($semesters ?? []);
    $notifikasiTerbaru = collect($notifications ?? []);

    $user = auth()->user();
    $hasPjHistory = $hasPjHistory ?? (
        $user
        && method_exists($user, 'penugasanPj')
        && $user->penugasanPj()->exists()
    );

    $filterMulai = request('tanggal_mulai', '');
    $filterSelesai = request('tanggal_selesai', '');
    $filterRuangan = request('ruangan_id', '');
    $filterJenis = request('jenis', '');
    $filterSemester = request('semester_id', '');

    $hasActiveFilter = $filterMulai !== '' || $filterSelesai !== '' || $filterRuangan !== '' || $filterJenis !== '' || $filterSemester !== '';
    $indexUrl = Route::has('mahasiswa.riwayat.index') ? route('mahasiswa.riwayat.index') : url('/mahasiswa/riwayat');

    $jenisLabels = [
        'peminjaman' => 'Peminjaman Ruangan',
        'pengajuan_pj' => 'Pengajuan & Penugasan PJ',
        'perubahan_sementara' => 'Perubahan Jadwal Sementara',
        'perubahan_permanen' => 'Perubahan Jadwal Permanen',
    ];
@endphp

@section('content')
    <div class="space-y-5">
        {{-- Ringkasan Notifikasi Status Terbaru (FR-12) --}}
        @if ($notifikasiTerbaru->isNotEmpty())
            <section class="card overflow-hidden" aria-label="Notifikasi terbaru">
                <div class="flex items-center justify-between border-b border-slate-100 bg-[#eef4fc]/70 px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-bold text-[#14274e]">Pembaruan Status Terbaru</h2>
                        <p class="text-xs text-slate-500">Notifikasi keputusan admin, pembatalan, dan pengalihan jadwal</p>
                    </div>
                    <span class="rounded-full bg-[#14274e] px-2.5 py-0.5 text-[11px] font-bold text-white">
                        {{ $notifikasiTerbaru->count() }}
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($notifikasiTerbaru->take(5) as $notif)
                        @php
                            $payload = data_get($notif, 'data', $notif);
                            $nStatus = data_get($payload, 'status') ?? data_get($payload, 'status_baru');
                            $nRuangan = data_get($payload, 'ruangan', 'Pembaruan Sistem');
                            $nTanggal = data_get($payload, 'tanggal');
                            $nJam = data_get($payload, 'jam');
                            $nPesan = data_get($payload, 'pesan') ?? data_get($payload, 'message');
                            $nAlasan = data_get($payload, 'alasan');
                        @endphp
                        <div class="flex flex-col justify-between gap-2 px-5 py-3.5 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-slate-900">{{ $nRuangan }}</p>
                                    @if ($nStatus)
                                        <x-status-badge :status="$nStatus" size="xs" />
                                    @endif
                                </div>
                                @if ($nTanggal || $nJam)
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ trim(implode(' · ', array_filter([$nTanggal, $nJam ? "{$nJam} WITA" : null]))) }}
                                    </p>
                                @endif
                                @if ($nPesan)
                                    <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $nPesan }}</p>
                                @endif
                                @if ($nAlasan)
                                    <p class="mt-1 text-xs text-slate-600"><span class="font-semibold text-slate-800">Alasan:</span> {{ $nAlasan }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Filter Riwayat (FR-13: tanggal, ruangan, jenis aktivitas, semester) --}}
        <section class="card p-5" aria-label="Filter riwayat aktivitas">
            <form method="GET" action="{{ $indexUrl }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-2">
                        <label for="hist-mulai" class="form-label">Dari Tanggal</label>
                        <input id="hist-mulai" name="tanggal_mulai" type="date" value="{{ $filterMulai }}" class="form-input">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="hist-selesai" class="form-label">Sampai Tanggal</label>
                        <input id="hist-selesai" name="tanggal_selesai" type="date" value="{{ $filterSelesai }}" class="form-input">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="hist-ruangan" class="form-label">Ruangan</label>
                        <select id="hist-ruangan" name="ruangan_id" class="form-input">
                            <option value="">Semua Ruangan</option>
                            @foreach ($ruangans as $room)
                                <option value="{{ data_get($room, 'id') }}" @selected((string) $filterRuangan === (string) data_get($room, 'id'))>
                                    {{ data_get($room, 'nama') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="hist-jenis" class="form-label">Jenis Aktivitas</label>
                        <select id="hist-jenis" name="jenis" class="form-input">
                            <option value="">Semua Aktivitas Saya</option>
                            <option value="peminjaman" @selected($filterJenis === 'peminjaman')>Peminjaman Ruangan</option>
                            <option value="pengajuan_pj" @selected($filterJenis === 'pengajuan_pj')>Pengajuan &amp; Penugasan PJ</option>
                            @if ($hasPjHistory)
                                <option value="perubahan_sementara" @selected($filterJenis === 'perubahan_sementara')>Perubahan Jadwal Sementara</option>
                                <option value="perubahan_permanen" @selected($filterJenis === 'perubahan_permanen')>Perubahan Jadwal Permanen</option>
                            @endif
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="hist-semester" class="form-label">Semester</label>
                        <select id="hist-semester" name="semester_id" class="form-input">
                            <option value="">Semua Semester</option>
                            @foreach ($semesters as $sem)
                                @php
                                    $semLabel = data_get($sem, 'label')
                                        ?? trim((string) data_get($sem, 'tahun_akademik') . ' ' . ucfirst((string) data_get($sem, 'jenis')));
                                @endphp
                                <option value="{{ data_get($sem, 'id') }}" @selected((string) $filterSemester === (string) data_get($sem, 'id'))>
                                    {{ $semLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end lg:col-span-1">
                        <button type="submit" class="btn-primary w-full px-3">Filter</button>
                    </div>
                </div>

                @if ($hasActiveFilter)
                    <div class="flex justify-end border-t border-slate-100 pt-3">
                        <a href="{{ $indexUrl }}" class="text-xs font-semibold text-rose-600 hover:underline">
                            Reset Semua Filter
                        </a>
                    </div>
                @endif
            </form>
        </section>

        {{-- Tabel / Timeline Riwayat Permanen (FR-13: tidak ada tombol hapus riwayat) --}}
        <section class="card overflow-hidden" aria-label="Daftar riwayat aktivitas">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-sm font-bold text-[#14274e] sm:text-base">
                        Catatan Riwayat ({{ $riwayats->count() }})
                    </h2>
                    <p class="text-xs text-slate-500">
                        Riwayat tersimpan permanen meskipun semester berganti, hak PJ berakhir, atau ruangan dinonaktifkan.
                    </p>
                </div>
            </div>

            @if ($riwayats->isNotEmpty())
                {{-- Tampilan Tabel Desktop --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Waktu (WITA)</th>
                                <th scope="col" class="px-4 py-3.5">Aktivitas &amp; Detail</th>
                                <th scope="col" class="px-4 py-3.5">Pelaku</th>
                                <th scope="col" class="px-4 py-3.5">Perubahan Status</th>
                                <th scope="col" class="px-5 py-3.5">Alasan / Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($riwayats as $log)
                                @php
                                    $waktu = data_get($log, 'waktu_label', data_get($log, 'created_at', '-'));
                                    $jenis = (string) data_get($log, 'jenis', '');
                                    $tindakanLabel = data_get($log, 'tindakan_label', $jenisLabels[$jenis] ?? ucfirst(str_replace(['.', '_'], ' ', (string) data_get($log, 'jenis_tindakan', 'Aktivitas'))));
                                    $ringkasan = data_get($log, 'ringkasan', data_get($log, 'ruangan', '-'));
                                    $pelaku = data_get($log, 'pelaku_label', data_get($log, 'pelaku.name') ?: 'Sistem');
                                    $statusSebelum = data_get($log, 'status_sebelum');
                                    $statusSesudah = data_get($log, 'status_sesudah');
                                    $alasan = data_get($log, 'alasan');
                                @endphp
                                <tr class="align-top hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-4 text-xs font-medium text-slate-600">
                                        {{ $waktu }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-bold text-[#14274e]">{{ $tindakanLabel }}</p>
                                        <p class="mt-0.5 text-xs text-slate-600">{{ $ringkasan }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs font-medium text-slate-700">
                                        {{ $pelaku }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($statusSebelum)
                                                <x-status-badge :status="$statusSebelum" size="xs" />
                                                <span class="text-xs text-slate-400" aria-hidden="true">→</span>
                                            @endif
                                            @if ($statusSesudah)
                                                <x-status-badge :status="$statusSesudah" size="xs" />
                                            @elseif (! $statusSebelum)
                                                <span class="text-xs text-slate-400">-</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs leading-relaxed text-slate-600">
                                        {{ $alasan ?: '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tampilan Kartu Responsif Ponsel --}}
                <div class="divide-y divide-slate-100 md:hidden">
                    @foreach ($riwayats as $log)
                        @php
                            $waktu = data_get($log, 'waktu_label', data_get($log, 'created_at', '-'));
                            $jenis = (string) data_get($log, 'jenis', '');
                            $tindakanLabel = data_get($log, 'tindakan_label', $jenisLabels[$jenis] ?? ucfirst(str_replace(['.', '_'], ' ', (string) data_get($log, 'jenis_tindakan', 'Aktivitas'))));
                            $ringkasan = data_get($log, 'ringkasan', data_get($log, 'ruangan', '-'));
                            $pelaku = data_get($log, 'pelaku_label', data_get($log, 'pelaku.name') ?: 'Sistem');
                            $statusSebelum = data_get($log, 'status_sebelum');
                            $statusSesudah = data_get($log, 'status_sesudah');
                            $alasan = data_get($log, 'alasan');
                        @endphp
                        <div class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-bold text-[#14274e]">{{ $tindakanLabel }}</p>
                                <span class="shrink-0 text-[11px] text-slate-500">{{ $waktu }}</span>
                            </div>
                            <p class="text-xs text-slate-600">{{ $ringkasan }}</p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($statusSebelum)
                                    <x-status-badge :status="$statusSebelum" size="xs" />
                                    <span class="text-xs text-slate-400">→</span>
                                @endif
                                @if ($statusSesudah)
                                    <x-status-badge :status="$statusSesudah" size="xs" />
                                @endif
                                <span class="ml-auto text-[11px] font-medium text-slate-500">Pelaku: {{ $pelaku }}</span>
                            </div>
                            @if ($alasan)
                                <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                    <span class="font-semibold">Alasan:</span> {{ $alasan }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-bold text-[#14274e]">Belum ada catatan riwayat</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Aktivitas peminjaman ruangan, pengajuan PJ, dan perubahan jadwal Anda akan tercatat otomatis di halaman ini.
                    </p>
                </div>
            @endif
        </section>
    </div>
@endsection
