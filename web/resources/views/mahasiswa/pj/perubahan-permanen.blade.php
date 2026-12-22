@extends('layouts.app')

@section('title', 'Pengajuan Perubahan Jadwal Permanen')
@section('header', 'Pengajuan Perubahan Jadwal Permanen')
@section('subheader', 'Usulkan perubahan rutin mulai tanggal efektif hingga akhir semester untuk persetujuan Admin Prodi (FR-07)')

@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $pjNama = $user?->name ?? ($previewUserName ?? 'PJ Mata Kuliah');
    $pjNim = $user?->username ?? ($previewUserNim ?? '-');

    $jadwalList = collect($jadwalList ?? []);
    $selectedJadwal = $jadwal ?? $jadwalList->first();
    $selectedJadwalId = old('jadwal_id', request('jadwal_id', data_get($selectedJadwal, 'id', '')));

    $ruangans = collect($ruangans ?? []);
    $pengajuanPermanenSaya = collect($pengajuanPermanenSaya ?? []);

    $hariOptions = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu (Khusus Laboratorium)',
    ];

    $storeAction = $action ?? (
        Route::has('mahasiswa.pj.permanen.store')
            ? route('mahasiswa.pj.permanen.store')
            : url('/mahasiswa/perubahan-permanen')
    );
    $mataKuliahUrl = Route::has('mahasiswa.pj.mata-kuliah.index')
        ? route('mahasiswa.pj.mata-kuliah.index')
        : url('/mahasiswa/mata-kuliah-saya');
@endphp

@section('header-actions')
    <a href="{{ $mataKuliahUrl }}" class="btn-secondary">
        Kembali ke Mata Kuliah Saya
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Formulir Pengajuan Perubahan Permanen (Gambar 10 Formulir C & FR-07) --}}
            <section class="lg:col-span-8">
                <div class="card p-6">
                    <div class="border-b border-slate-100 pb-4">
                        <h2 class="text-base font-bold text-[#14274e] sm:text-lg">
                            Formulir Perubahan Jadwal Permanen
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Berlaku mulai tanggal efektif sampai akhir semester setelah disetujui Admin Prodi. Selama berstatus <strong>Menunggu</strong>, jadwal lama tetap berlaku.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="mt-4">
                            <x-alert type="error" title="Pengajuan perubahan permanen gagal" :dismissible="false">
                                {{ $errors->first() }}
                            </x-alert>
                        </div>
                    @endif

                    <form method="POST" action="{{ $storeAction }}" data-pj-schedule-form="permanen" class="mt-5 space-y-4" novalidate>
                        @csrf

                        {{-- Identitas PJ Otomatis (FR-07) --}}
                        <div class="grid grid-cols-1 gap-3 rounded-xl border border-blue-100 bg-[#eef4fc] p-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Nama PJ</p>
                                <p class="mt-0.5 text-sm font-bold text-[#14274e]">{{ $pjNama }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">NIM</p>
                                <p class="mt-0.5 text-sm font-bold text-[#14274e]">{{ $pjNim }}</p>
                            </div>
                        </div>

                        {{-- Pilihan Jadwal Kuliah / Praktikum yang Akan Diubah --}}
                        <div>
                            <label for="perm-jadwal" class="form-label">Jadwal Kuliah / Praktikum Asal <span class="text-rose-600">*</span></label>
                            <select
                                id="perm-jadwal"
                                name="jadwal_id"
                                required
                                class="form-input @error('jadwal_id') form-input-error @enderror"
                            >
                                <option value="">-- Pilih Jadwal Kelas yang Anda Pegang --</option>
                                @foreach ($jadwalList as $j)
                                    @php
                                        $jId = data_get($j, 'id');
                                        $jMk = data_get($j, 'mataKuliah.nama', data_get($j, 'mata_kuliah', 'Mata Kuliah'));
                                        $jKelas = data_get($j, 'kelas.nama', data_get($j, 'kelas', 'Reguler'));
                                        $jJenis = ucfirst((string) data_get($j, 'jenis_kegiatan', 'kuliah'));
                                        $jHari = $hariOptions[(int) data_get($j, 'hari', 1)] ?? '-';
                                        $jJam = str_replace(':', '.', substr((string) data_get($j, 'jam_mulai', ''), 0, 5)) . '–' . str_replace(':', '.', substr((string) data_get($j, 'jam_selesai', ''), 0, 5));
                                        $jRuang = data_get($j, 'ruangan.nama', data_get($j, 'ruangan', '-'));
                                    @endphp
                                    <option value="{{ $jId }}" @selected((string) $selectedJadwalId === (string) $jId)>
                                        [{{ $jJenis }}] {{ $jMk }} ({{ $jKelas }}) — {{ explode(' ', $jHari)[0] }}, {{ $jJam }} WITA · {{ $jRuang }}
                                    </option>
                                @endforeach
                            </select>
                            @error('jadwal_id')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="perm-ruangan" class="form-label">Ruangan Baru <span class="text-rose-600">*</span></label>
                                <select
                                    id="perm-ruangan"
                                    name="ruangan_baru_id"
                                    required
                                    data-pj-room
                                    class="form-input @error('ruangan_baru_id') form-input-error @enderror"
                                >
                                    <option value="">-- Pilih Ruangan Aktif --</option>
                                    @foreach ($ruangans as $room)
                                        @if ((bool) data_get($room, 'is_aktif', true))
                                            <option
                                                value="{{ data_get($room, 'id') }}"
                                                data-room-jenis="{{ data_get($room, 'jenis', 'kelas') }}"
                                                @selected((string) old('ruangan_baru_id') === (string) data_get($room, 'id'))
                                            >
                                                {{ data_get($room, 'nama') }} ({{ data_get($room, 'jenis') === 'laboratorium' ? 'Lab' : 'Kelas' }} · {{ data_get($room, 'kapasitas', 0) }} org)
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('ruangan_baru_id')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="perm-hari" class="form-label">Hari Baru <span class="text-rose-600">*</span></label>
                                <select
                                    id="perm-hari"
                                    name="hari_baru"
                                    required
                                    data-pj-day
                                    class="form-input @error('hari_baru') form-input-error @enderror"
                                >
                                    <option value="">-- Pilih Hari (Senin–Sabtu) --</option>
                                    @foreach ($hariOptions as $hariNum => $hariLabel)
                                        <option value="{{ $hariNum }}" @selected((string) old('hari_baru') === (string) $hariNum)>
                                            {{ $hariLabel }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('hari_baru')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="perm-mulai" class="form-label">Jam Mulai Baru <span class="text-rose-600">*</span></label>
                                <input
                                    id="perm-mulai"
                                    name="jam_mulai_baru"
                                    type="time"
                                    min="06:00"
                                    max="18:00"
                                    step="60"
                                    value="{{ old('jam_mulai_baru', '08:00') }}"
                                    required
                                    data-pj-start
                                    class="form-input @error('jam_mulai_baru') form-input-error @enderror"
                                >
                                @error('jam_mulai_baru')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="perm-selesai" class="form-label">Jam Selesai Baru <span class="text-rose-600">*</span></label>
                                <input
                                    id="perm-selesai"
                                    name="jam_selesai_baru"
                                    type="time"
                                    min="06:00"
                                    max="18:00"
                                    step="60"
                                    value="{{ old('jam_selesai_baru', '09:40') }}"
                                    required
                                    data-pj-end
                                    class="form-input @error('jam_selesai_baru') form-input-error @enderror"
                                >
                                @error('jam_selesai_baru')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="perm-efektif" class="form-label">Tanggal Mulai Berlaku <span class="text-rose-600">*</span></label>
                                <input
                                    id="perm-efektif"
                                    name="tanggal_efektif"
                                    type="date"
                                    value="{{ old('tanggal_efektif', now('Asia/Makassar')->addDays(7)->toDateString()) }}"
                                    required
                                    class="form-input @error('tanggal_efektif') form-input-error @enderror"
                                >
                                @error('tanggal_efektif')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div data-pj-warning class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"></div>

                        <div>
                            <label for="perm-alasan" class="form-label">Alasan Perubahan Permanen <span class="text-rose-600">*</span></label>
                            <textarea
                                id="perm-alasan"
                                name="alasan"
                                rows="4"
                                required
                                placeholder="Jelaskan alasan perubahan jadwal permanen sesuai arahan dosen pengampu atau kebutuhan kelas..."
                                class="form-input @error('alasan') form-input-error @enderror"
                            >{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <a href="{{ $mataKuliahUrl }}" class="btn-secondary">Batal</a>
                            <button type="submit" data-pj-submit class="btn-primary px-6">
                                Kirim Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Kolom Kanan: Info Aturan Perubahan Permanen (FR-07 & FR-08) --}}
            <aside class="space-y-4 lg:col-span-4">
                <div class="card p-5">
                    <h3 class="text-sm font-bold text-[#14274e]">Alur Perubahan Permanen</h3>
                    <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-slate-600">
                        <li>• Sistem memeriksa seluruh tanggal pertemuan sejak <strong>tanggal mulai berlaku</strong> hingga akhir semester (FR-11).</li>
                        <li>• Pengajuan valid berstatus <strong>Menunggu</strong> dan dapat Anda batalkan sebelum Admin Prodi memutuskan.</li>
                        <li>• Jadwal lama tetap berjalan dan waktu baru belum dikunci selama menunggu persetujuan.</li>
                        <li>• Jika ditolak, Admin Prodi wajib mencantumkan alasan yang dapat Anda baca di daftar status di bawah.</li>
                    </ul>
                </div>
            </aside>
        </div>

        {{-- Daftar Status Pengajuan Perubahan Permanen Saya (FR-07 & FR-12) --}}
        <section class="card overflow-hidden" aria-label="Daftar pengajuan perubahan permanen saya">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-[#14274e] sm:text-base">
                    Status Pengajuan Perubahan Permanen ({{ $pengajuanPermanenSaya->count() }})
                </h2>
                <p class="text-xs text-slate-500">Status yang berlaku: Menunggu, Disetujui, Ditolak, atau Dibatalkan.</p>
            </div>

            @if ($pengajuanPermanenSaya->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($pengajuanPermanenSaya as $item)
                        @php
                            $pId = data_get($item, 'id');
                            $mkNama = data_get($item, 'jadwal.mataKuliah.nama', data_get($item, 'mata_kuliah', 'Mata Kuliah'));
                            $kelasNama = data_get($item, 'jadwal.kelas.nama', data_get($item, 'kelas', 'Reguler'));
                            $ruangBaru = data_get($item, 'ruanganBaru.nama', data_get($item, 'ruangan_baru', '-'));
                            $hariBaru = explode(' ', $hariOptions[(int) data_get($item, 'hari_baru', 1)] ?? '-')[0];
                            $jamBaru = str_replace(':', '.', substr((string) data_get($item, 'jam_mulai_baru', ''), 0, 5)) . '–' . str_replace(':', '.', substr((string) data_get($item, 'jam_selesai_baru', ''), 0, 5));
                            $efektif = data_get($item, 'tanggal_efektif_label', data_get($item, 'tanggal_efektif', '-'));
                            $status = strtolower((string) data_get($item, 'status', 'menunggu'));
                            $alasanKeputusan = data_get($item, 'alasan_keputusan');

                            $batalUrl = Route::has('mahasiswa.pj.permanen.batalkan')
                                ? route('mahasiswa.pj.permanen.batalkan', $pId)
                                : url("/mahasiswa/perubahan-permanen/{$pId}/batalkan");
                        @endphp
                        <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-[#14274e]">{{ $mkNama }} ({{ $kelasNama }})</p>
                                    <x-status-badge :status="$status" size="xs" />
                                </div>
                                <p class="text-xs font-medium text-slate-700">
                                    Usulan: Setiap <strong>{{ $hariBaru }}, {{ $jamBaru }} WITA</strong> di <strong>{{ $ruangBaru }}</strong> · Mulai {{ $efektif }}
                                </p>
                                @if ($status === 'ditolak' && $alasanKeputusan)
                                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-900">
                                        <span class="font-bold">Alasan Penolakan Admin:</span> {{ $alasanKeputusan }}
                                    </div>
                                @endif
                            </div>

                            @if ($status === 'menunggu')
                                <form method="POST" action="{{ $batalUrl }}" class="shrink-0">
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
                    Belum ada pengajuan perubahan jadwal permanen.
                </div>
            @endif
        </section>
    </div>
@endsection
