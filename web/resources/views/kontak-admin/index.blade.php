@extends('layouts.app')

@section('title', 'Kontak Admin Prodi')
@section('header', 'Kontak Admin Prodi')
@section('subheader', 'Program Studi S1 Teknologi Informasi · Fakultas Teknik ULM')

@php
    use Illuminate\Support\Facades\Route;

    $isAdminView = (bool) ($admin ?? false);
    $kontakResmi = $kontakResmi ?? null;
    $penugasanAktifList = collect($penugasanAktifList ?? []);
    $laporanSaya = collect($laporanSaya ?? []);

    $canSubmitLaporan = ! $isAdminView && (isset($action) || Route::has('mahasiswa.kontak-admin.store'));
    $storeAction = $action ?? (
        Route::has('mahasiswa.kontak-admin.store')
            ? route('mahasiswa.kontak-admin.store')
            : '#'
    );
@endphp

@section('content')
    <div class="space-y-6">
        {{-- Bagian 1: Informasi Kontak Resmi Admin Prodi (Admin & Mahasiswa) --}}
        <x-card title="Informasi kontak resmi" subtitle="Saluran resmi komunikasi Program Studi S1 Teknologi Informasi">
            <div class="space-y-4">
                @if ($kontakResmi)
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        @if (data_get($kontakResmi, 'nama_unit'))
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">Unit Layanan</dt>
                                <dd class="mt-0.5 font-semibold text-[#14274e]">{{ data_get($kontakResmi, 'nama_unit') }}</dd>
                            </div>
                        @endif
                        @if (data_get($kontakResmi, 'jam_layanan'))
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">Jam Layanan (WITA)</dt>
                                <dd class="mt-0.5 font-semibold text-slate-800">{{ data_get($kontakResmi, 'jam_layanan') }}</dd>
                            </div>
                        @endif
                        @if (data_get($kontakResmi, 'saluran'))
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-semibold text-slate-500">Saluran Resmi</dt>
                                <dd class="mt-0.5 font-semibold text-slate-800">{{ data_get($kontakResmi, 'saluran') }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <x-alert type="info" :dismissible="false">
                        Informasi kontak Admin Prodi belum tersedia.
                    </x-alert>

                    @if ($isAdminView)
                        <p class="text-sm leading-relaxed text-slate-600">
                            Penyimpanan kontak resmi belum tersedia. Informasi kontak belum dapat diubah melalui aplikasi.
                        </p>
                    @else
                        <p class="text-sm leading-relaxed text-slate-600">
                            Jika penugasan PJ keliru, siapkan nama mata kuliah, kelas atau paralel, dan semester saat menghubungi Admin Prodi.
                        </p>
                    @endif
                @endif
            </div>
        </x-card>

        {{-- Bagian 2: Laporan Penugasan PJ Keliru (Khusus Mahasiswa & PJ, FR-01) --}}
        @if (! $isAdminView)
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <x-card
                        title="Laporkan Penugasan PJ yang Keliru"
                        subtitle="Kirim laporan agar Admin Prodi dapat memeriksa dan mencabut penugasan PJ yang tidak sesuai"
                    >
                        @if ($errors->any())
                            <div class="mb-4">
                                <x-alert type="error" title="Laporan belum dapat dikirim" :dismissible="false">
                                    {{ $errors->first() }}
                                </x-alert>
                            </div>
                        @endif

                        @if (! $canSubmitLaporan)
                            <div class="mb-4">
                                <x-alert type="warning" :dismissible="false">
                                    Pengiriman laporan langsung melalui formulir sedang disiapkan. Untuk sementara, silakan hubungi Admin Prodi secara langsung dengan menyiapkan nama mata kuliah, kelas atau paralel, dan semester.
                                </x-alert>
                            </div>
                        @endif

                        <form method="POST" action="{{ $storeAction }}" class="space-y-4" novalidate>
                            @csrf

                            <x-form-select
                                name="penugasan_id"
                                id="kontak-penugasan"
                                label="Penugasan PJ Terkait (opsional)"
                                placeholder="-- Pilih kelas / penugasan PJ jika relevan --"
                                :disabled="! $canSubmitLaporan"
                            >
                                @foreach ($penugasanAktifList as $penugasan)
                                    @php
                                        $penId = data_get($penugasan, 'id');
                                        $mkNama = data_get($penugasan, 'kelas.mataKuliah.nama', data_get($penugasan, 'mata_kuliah', 'Mata Kuliah'));
                                        $kelasNama = data_get($penugasan, 'kelas.nama', data_get($penugasan, 'kelas', 'Reguler'));
                                        $pjNama = data_get($penugasan, 'mahasiswa.name', data_get($penugasan, 'pj_nama', 'PJ'));
                                    @endphp
                                    <option value="{{ $penId }}" @selected((string) old('penugasan_id') === (string) $penId)>
                                        {{ $mkNama }} ({{ $kelasNama }}) — PJ saat ini: {{ $pjNama }}
                                    </option>
                                @endforeach
                            </x-form-select>

                            <x-form-textarea
                                name="pesan"
                                id="kontak-pesan"
                                label="Pesan / Uraian Laporan"
                                :rows="5"
                                :required="true"
                                :disabled="! $canSubmitLaporan"
                                placeholder="Jelaskan detail penugasan PJ yang keliru (nama mata kuliah, kelas/paralel, semester, dan alasan koreksi)..."
                            />

                            <div class="flex justify-end border-t border-slate-100 pt-4">
                                <x-button type="submit" variant="primary" :disabled="! $canSubmitLaporan">
                                    Kirim Laporan
                                </x-button>
                            </div>
                        </form>
                    </x-card>
                </div>

                <div class="lg:col-span-5">
                    <x-card
                        title="Laporan Saya ({{ $laporanSaya->count() }})"
                        subtitle="Status penanganan laporan penugasan PJ oleh Admin Prodi"
                        :padding="false"
                    >
                        @if ($laporanSaya->isNotEmpty())
                            <div class="divide-y divide-slate-100">
                                @foreach ($laporanSaya as $laporan)
                                    @php
                                        $lStatus = strtolower((string) data_get($laporan, 'status', 'baru'));
                                        $lPesan = data_get($laporan, 'pesan', '-');
                                        $lWaktu = data_get($laporan, 'waktu_label', data_get($laporan, 'created_at'));
                                        $lKelas = data_get($laporan, 'penugasan.kelas.mataKuliah.nama', data_get($laporan, 'kelas_label'));
                                    @endphp
                                    <div class="space-y-1.5 px-5 py-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <x-status-badge :status="$lStatus" size="xs" />
                                            @if ($lWaktu)
                                                <span class="text-[11px] text-slate-400">{{ $lWaktu }}</span>
                                            @endif
                                        </div>
                                        @if ($lKelas)
                                            <p class="text-xs font-bold text-[#14274e]">{{ $lKelas }}</p>
                                        @endif
                                        <p class="text-xs leading-relaxed text-slate-600">{{ $lPesan }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <x-empty-state
                                title="Belum ada laporan"
                                description="Riwayat laporan penugasan PJ keliru yang Anda kirim akan muncul di sini."
                            />
                        @endif
                    </x-card>
                </div>
            </div>
        @endif
    </div>
@endsection
