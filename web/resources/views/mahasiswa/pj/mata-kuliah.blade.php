@extends('layouts.app')

@section('title', 'Mata Kuliah Saya (PJ)')
@section('header', 'Mata Kuliah Saya')
@section('subheader', 'Kelola jadwal kuliah & praktikum kelas yang Anda pegang sebagai PJ aktif (FR-01, FR-05, FR-06, FR-07)')

@php
    use Illuminate\Support\Facades\Route;

    $penugasanAktif = collect($penugasanAktif ?? []);
    $hariNames = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    $pengajuanPjUrl = Route::has('mahasiswa.pj.pengajuan.index')
        ? route('mahasiswa.pj.pengajuan.index')
        : url('/mahasiswa/pengajuan-pj');
    $permanenIndexUrl = Route::has('mahasiswa.pj.permanen.index')
        ? route('mahasiswa.pj.permanen.index')
        : url('/mahasiswa/perubahan-permanen');
@endphp

@section('header-actions')
    <a href="{{ $permanenIndexUrl }}" class="btn-secondary">
        Status Perubahan Permanen
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        @forelse ($penugasanAktif as $penugasan)
            @php
                $penugasanId = data_get($penugasan, 'id');
                $kelas = data_get($penugasan, 'kelas', $penugasan);
                $mkKode = data_get($kelas, 'mataKuliah.kode', data_get($penugasan, 'kode_mk', ''));
                $mkNama = data_get($kelas, 'mataKuliah.nama', data_get($penugasan, 'nama_mk', 'Mata Kuliah'));
                $mkSks = data_get($kelas, 'mataKuliah.sks', data_get($penugasan, 'sks'));
                $kelasNama = data_get($kelas, 'nama', data_get($penugasan, 'kelas_nama', 'Reguler'));
                $semesterLabel = data_get($kelas, 'semester.tahun_akademik')
                    ? trim(data_get($kelas, 'semester.tahun_akademik') . ' ' . ucfirst((string) data_get($kelas, 'semester.jenis')))
                    : data_get($penugasan, 'semester_label', 'Semester Aktif');

                $jadwalUtamas = collect(data_get($kelas, 'jadwalUtama', data_get($penugasan, 'jadwal_utama', [])));
                $pertemuans = collect(data_get($penugasan, 'pertemuan_mendatang', []));

                $mundurUrl = Route::has('mahasiswa.pj.mundur')
                    ? route('mahasiswa.pj.mundur', $penugasanId)
                    : url("/mahasiswa/penugasan-pj/{$penugasanId}/mundur");
            @endphp

            <section class="card overflow-hidden">
                {{-- Header Kartu Kelas --}}
                <div class="flex flex-col justify-between gap-4 border-b border-slate-200 bg-[#eef4fc]/70 px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-[#14274e] px-2.5 py-0.5 text-[11px] font-bold text-white">
                                {{ $mkKode ?: 'PJ AKTIF' }}
                            </span>
                            <span class="rounded-md bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#14274e] ring-1 ring-inset ring-blue-200">
                                Kelas {{ $kelasNama }}
                            </span>
                            @if ($mkSks)
                                <span class="text-xs font-semibold text-slate-600">{{ $mkSks }} SKS Teori</span>
                            @endif
                        </div>

                        <h2 class="mt-2 text-lg font-extrabold text-[#14274e]">{{ $mkNama }}</h2>
                        <p class="text-xs text-slate-600">
                            {{ $semesterLabel }} · Penugasan PJ mencakup perkuliahan dan praktikum kelas ini.
                        </p>
                    </div>

                    <button
                        type="button"
                        data-resign-pj-trigger
                        data-resign-url="{{ $mundurUrl }}"
                        data-resign-kelas="{{ $mkNama }} ({{ $kelasNama }})"
                        class="btn-danger shrink-0 px-3.5 py-2 text-xs"
                    >
                        Berhenti sebagai PJ
                    </button>
                </div>

                <div class="grid grid-cols-1 divide-y divide-slate-200 lg:grid-cols-12 lg:divide-x lg:divide-y-0">
                    {{-- Kolom Kiri: Jadwal Utama Rutin (Kuliah & Praktikum) -> FR-07 Perubahan Permanen --}}
                    <div class="p-5 lg:col-span-5">
                        <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Jadwal Utama Mingguan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Perubahan permanen memerlukan persetujuan Admin Prodi.</p>

                        <div class="mt-4 space-y-3">
                            @forelse ($jadwalUtamas as $jadwal)
                                @php
                                    $jId = data_get($jadwal, 'id');
                                    $jJenis = strtolower((string) data_get($jadwal, 'jenis_kegiatan', 'kuliah'));
                                    $jHari = $hariNames[(int) data_get($jadwal, 'hari', 1)] ?? data_get($jadwal, 'hari_label', '-');
                                    $jMulai = str_replace(':', '.', substr((string) data_get($jadwal, 'jam_mulai', ''), 0, 5));
                                    $jSelesai = str_replace(':', '.', substr((string) data_get($jadwal, 'jam_selesai', ''), 0, 5));
                                    $jRuangan = data_get($jadwal, 'ruangan.nama', data_get($jadwal, 'ruangan', '-'));

                                    $permanenCreateUrl = Route::has('mahasiswa.pj.permanen.create')
                                        ? route('mahasiswa.pj.permanen.create', $jId)
                                        : url("/mahasiswa/perubahan-permanen/baru?jadwal_id={$jId}");
                                @endphp
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <x-status-badge :status="$jJenis" size="xs" />
                                        <span class="text-xs font-bold text-[#14274e]">{{ $jRuangan }}</span>
                                    </div>
                                    <p class="mt-2 text-sm font-bold text-slate-900">
                                        Setiap {{ $jHari }}, {{ $jMulai }}–{{ $jSelesai }} WITA
                                    </p>
                                    <div class="mt-3 flex justify-end border-t border-slate-200/70 pt-2.5">
                                        <a href="{{ $permanenCreateUrl }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                                            Ajukan Perubahan Permanen →
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-500">
                                    Jadwal utama kelas ini belum ditambahkan oleh Admin Prodi.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Kolom Kanan: Pertemuan Mendatang -> FR-06 Perubahan Sementara & Batalkan Perubahan --}}
                    <div class="p-5 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Pertemuan Mendatang</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Pindahkan satu pertemuan langsung tanpa persetujuan admin (tidak mengubah jadwal utama).</p>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2.5">
                            @forelse ($pertemuans as $pertemuan)
                                @php
                                    $ptId = data_get($pertemuan, 'id');
                                    $ptJenis = strtolower((string) data_get($pertemuan, 'jadwal.jenis_kegiatan', data_get($pertemuan, 'jenis_kegiatan', 'kuliah')));
                                    $ptTanggal = data_get($pertemuan, 'tanggal_label', data_get($pertemuan, 'tanggal', '-'));
                                    $ptMulai = str_replace(':', '.', substr((string) data_get($pertemuan, 'jam_mulai', ''), 0, 5));
                                    $ptSelesai = str_replace(':', '.', substr((string) data_get($pertemuan, 'jam_selesai', ''), 0, 5));
                                    $ptRuangan = data_get($pertemuan, 'ruangan.nama', data_get($pertemuan, 'ruangan', '-'));
                                    $isDipindahkan = (bool) data_get($pertemuan, 'dipindahkan', false);

                                    $ubahSementaraUrl = Route::has('mahasiswa.pj.sementara.create')
                                        ? route('mahasiswa.pj.sementara.create', $ptId)
                                        : url("/mahasiswa/pertemuan/{$ptId}/ubah-sementara");
                                    $batalPerubahanUrl = Route::has('mahasiswa.pj.sementara.batalkan')
                                        ? route('mahasiswa.pj.sementara.batalkan', $ptId)
                                        : url("/mahasiswa/pertemuan/{$ptId}/batalkan-perubahan");
                                @endphp

                                <div class="flex flex-col justify-between gap-3 rounded-xl border p-3.5 sm:flex-row sm:items-center {{ $isDipindahkan ? 'border-orange-200 bg-orange-50/50' : 'border-slate-200 bg-white' }}">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-status-badge :status="$ptJenis" size="xs" />
                                            @if ($isDipindahkan)
                                                <x-status-badge status="perubahan_sementara" size="xs" />
                                            @endif
                                        </div>
                                        <p class="mt-1.5 text-sm font-bold text-slate-900">
                                            {{ $ptTanggal }} · {{ $ptMulai }}–{{ $ptSelesai }} WITA
                                        </p>
                                        <p class="text-xs text-slate-600">Ruangan: <strong class="text-[#14274e]">{{ $ptRuangan }}</strong></p>
                                    </div>

                                    {{-- FR-06: Ubah Jadwal Sementara & Batalkan Perubahan (tanpa tombol Batalkan Pertemuan) --}}
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ $ubahSementaraUrl }}" class="btn-primary px-3 py-1.5 text-xs">
                                            Ubah Jadwal Sementara
                                        </a>
                                        @if ($isDipindahkan)
                                            <form method="POST" action="{{ $batalPerubahanUrl }}">
                                                @csrf
                                                <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                                    Batalkan Perubahan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                                    Belum ada jadwal pertemuan mendatang untuk kelas ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        @empty
            <section class="card px-6 py-12 text-center">
                <h2 class="text-base font-bold text-[#14274e]">Anda belum memiliki penugasan PJ aktif</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Ajukan diri pada kelas yang belum memiliki PJ di menu Pengajuan PJ. Setelah disetujui Admin Prodi, kelas kuliah dan praktikumnya akan muncul di sini.
                </p>
                <div class="mt-5">
                    <a href="{{ $pengajuanPjUrl }}" class="btn-primary">Buka Pengajuan PJ</a>
                </div>
            </section>
        @endforelse
    </div>
@endsection

@push('modals')
    {{-- Modal Konfirmasi Berhenti sebagai PJ (terhubung ke PjController::mundur dengan field konfirmasi=1) --}}
    <div
        id="resign-pj-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="resign-pj-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <form id="resign-pj-form" method="POST" action="#">
                @csrf
                <div class="p-6">
                    <h3 id="resign-pj-title" class="text-base font-bold text-[#14274e]">
                        Konfirmasi Berhenti sebagai PJ
                    </h3>
                    <p id="resign-pj-kelas" class="mt-2 rounded-lg bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-900"></p>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                        Hak PJ Anda untuk kuliah dan praktikum kelas ini akan <strong>langsung berakhir</strong> tanpa menunggu persetujuan admin, dan kelas kembali terbuka untuk pengajuan PJ baru. Penugasan PJ di kelas lain tetap aktif.
                    </p>

                    <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                        <input
                            id="resign-pj-checkbox"
                            type="checkbox"
                            name="konfirmasi"
                            value="1"
                            required
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                        >
                        <span>Saya yakin ingin berhenti sebagai PJ untuk kelas tersebut.</span>
                    </label>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-modal-close class="btn-secondary">Kembali</button>
                    <button id="resign-pj-submit" type="submit" disabled class="btn-danger w-full sm:w-auto">
                        Ya, Berhenti sebagai PJ
                    </button>
                </div>
            </form>
        </div>
    </div>
@endpush
