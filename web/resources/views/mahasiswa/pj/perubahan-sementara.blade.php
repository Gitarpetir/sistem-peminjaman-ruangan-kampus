@extends('layouts.app')

@section('title', 'Ubah Jadwal Sementara')
@section('header', 'Ubah Jadwal Sementara (1 Pertemuan)')
@section('subheader', 'Perpindahan satu pertemuan tanpa mengubah jadwal utama mingguan (FR-06)')

@php
    use Illuminate\Support\Facades\Route;

    $pertemuan = $pertemuan ?? null;
    $ruangans = collect($ruangans ?? []);
    $pertemuanId = data_get($pertemuan, 'id');

    $mkNama = data_get($pertemuan, 'jadwal.mataKuliah.nama', data_get($pertemuan, 'mata_kuliah', 'Mata Kuliah'));
    $mkKode = data_get($pertemuan, 'jadwal.mataKuliah.kode', data_get($pertemuan, 'kode_mk', ''));
    $mkSks = (int) data_get($pertemuan, 'jadwal.mataKuliah.sks', data_get($pertemuan, 'sks', 0));
    $kelasNama = data_get($pertemuan, 'jadwal.kelas.nama', data_get($pertemuan, 'kelas', 'Reguler'));
    $jenisKegiatan = strtolower((string) data_get($pertemuan, 'jadwal.jenis_kegiatan', data_get($pertemuan, 'jenis_kegiatan', 'kuliah')));

    $ruanganAsal = data_get($pertemuan, 'ruangan.nama', data_get($pertemuan, 'ruangan_asal', '-'));
    $tanggalAsal = data_get($pertemuan, 'tanggal_label', data_get($pertemuan, 'tanggal', '-'));
    $jamAsal = trim(
        str_replace(':', '.', substr((string) data_get($pertemuan, 'jam_mulai', ''), 0, 5))
        . '–'
        . str_replace(':', '.', substr((string) data_get($pertemuan, 'jam_selesai', ''), 0, 5))
    ) . ' WITA';

    $durasiTeoriMenit = $mkSks > 0 ? $mkSks * 50 : null;

    $selectedRoomId = old('ruangan_baru_id', data_get($pertemuan, 'ruangan_id', ''));
    $selectedTanggal = old('tanggal_baru', data_get($pertemuan, 'tanggal_iso', now('Asia/Makassar')->toDateString()));
    $selectedMulai = old('jam_mulai_baru', substr((string) data_get($pertemuan, 'jam_mulai', '08:00'), 0, 5));
    $selectedSelesai = old('jam_selesai_baru', substr((string) data_get($pertemuan, 'jam_selesai', '09:40'), 0, 5));

    // State khusus FR-06: bentrok peminjaman umum tanpa surat (minta konfirmasi) vs dengan surat terverifikasi (ditolak)
    $takeoverWarning = $takeoverWarning ?? session('takeover_warning');
    $blockedByVerifiedLetter = $blockedByVerifiedLetter ?? session('blocked_by_verified_letter');

    $storeAction = $action ?? (
        Route::has('mahasiswa.pj.sementara.store')
            ? route('mahasiswa.pj.sementara.store', $pertemuanId)
            : url("/mahasiswa/pertemuan/{$pertemuanId}/ubah-sementara")
    );
    $mataKuliahUrl = Route::has('mahasiswa.pj.mata-kuliah.index')
        ? route('mahasiswa.pj.mata-kuliah.index')
        : url('/mahasiswa/mata-kuliah-saya');
    $ketersediaanUrl = Route::has('mahasiswa.ketersediaan.index')
        ? route('mahasiswa.ketersediaan.index')
        : url('/mahasiswa/ketersediaan');
@endphp

@section('header-actions')
    <a href="{{ $mataKuliahUrl }}" class="btn-secondary">
        Kembali ke Mata Kuliah Saya
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section class="space-y-5 lg:col-span-8">
            {{-- Peringatan Pengambilalihan Peminjaman Tanpa Surat Terverifikasi (FR-06) --}}
            @if ($takeoverWarning)
                <div class="rounded-xl border-2 border-amber-400 bg-amber-50 p-5 text-amber-950 shadow-sm" role="alert">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-200 text-amber-900" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-extrabold text-amber-950">
                                Konfirmasi Pengambilalihan Ruangan (FR-06)
                            </h2>
                            <p class="mt-1 text-xs leading-relaxed text-amber-900">
                                {{ is_string($takeoverWarning) ? $takeoverWarning : 'Ruangan dan waktu tujuan sedang terisi peminjaman mahasiswa tanpa surat terverifikasi. Jika Anda melanjutkan, peminjaman tersebut akan dibatalkan (status Dialihkan) untuk keperluan kelas dan peminjam akan menerima notifikasi.' }}
                            </p>
                            <p class="mt-1.5 text-[11px] font-medium text-amber-800">
                                Identitas dan keperluan peminjam tetap dijaga privat.
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ $mataKuliahUrl }}" class="btn-secondary text-xs">
                                    Kembali
                                </a>
                                <form method="POST" action="{{ $storeAction }}">
                                    @csrf
                                    <input type="hidden" name="ruangan_baru_id" value="{{ $selectedRoomId }}">
                                    <input type="hidden" name="tanggal_baru" value="{{ $selectedTanggal }}">
                                    <input type="hidden" name="jam_mulai_baru" value="{{ $selectedMulai }}">
                                    <input type="hidden" name="jam_selesai_baru" value="{{ $selectedSelesai }}">
                                    <input type="hidden" name="alasan" value="{{ old('alasan') }}">
                                    <input type="hidden" name="konfirmasi_ambil_alih" value="1">
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-amber-700">
                                        Konfirmasi Perubahan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Penolakan Jika Dilindungi Surat Terverifikasi (FR-06 & FR-11) --}}
            @if ($blockedByVerifiedLetter)
                <x-alert type="error" title="Pengambilalihan Ditolak — Dilindungi Surat Terverifikasi" :dismissible="false">
                    {{ is_string($blockedByVerifiedLetter) ? $blockedByVerifiedLetter : 'Ruangan pada waktu tersebut sudah memiliki peminjaman dengan surat terverifikasi Ketua Prodi sehingga tidak dapat diambil alih. Silakan pilih waktu atau ruangan lain, atau berkoordinasi dengan dosen dan Admin Prodi.' }}
                </x-alert>
            @endif

            {{-- Formulir Perubahan Jadwal Sementara (Gambar 10 Formulir B) --}}
            <div class="card p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-[#14274e] sm:text-lg">
                        Formulir Perubahan Jadwal Sementara
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Hanya berlaku untuk <strong>1 pertemuan terpilih</strong> dan langsung berlaku tanpa persetujuan admin setelah validasi bentrok berhasil.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mt-4">
                        <x-alert type="error" title="Perubahan sementara belum dapat disimpan" :dismissible="false">
                            {{ $errors->first() }}
                        </x-alert>
                    </div>
                @endif

                <form method="POST" action="{{ $storeAction }}" data-pj-schedule-form="sementara" class="mt-5 space-y-4" novalidate>
                    @csrf

                    <div>
                        <label for="temp-ruangan" class="form-label">Ruangan Baru <span class="text-rose-600">*</span></label>
                        <select
                            id="temp-ruangan"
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
                                        @selected((string) $selectedRoomId === (string) data_get($room, 'id'))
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

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="temp-tanggal" class="form-label">Tanggal Baru (WITA) <span class="text-rose-600">*</span></label>
                            <input
                                id="temp-tanggal"
                                name="tanggal_baru"
                                type="date"
                                value="{{ $selectedTanggal }}"
                                required
                                data-pj-date
                                class="form-input @error('tanggal_baru') form-input-error @enderror"
                            >
                            @error('tanggal_baru')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="temp-mulai" class="form-label">Jam Mulai Baru <span class="text-rose-600">*</span></label>
                            <input
                                id="temp-mulai"
                                name="jam_mulai_baru"
                                type="time"
                                min="06:00"
                                max="18:00"
                                step="60"
                                value="{{ $selectedMulai }}"
                                required
                                data-pj-start
                                class="form-input @error('jam_mulai_baru') form-input-error @enderror"
                            >
                            @error('jam_mulai_baru')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="temp-selesai" class="form-label">Jam Selesai Baru <span class="text-rose-600">*</span></label>
                            <input
                                id="temp-selesai"
                                name="jam_selesai_baru"
                                type="time"
                                min="06:00"
                                max="18:00"
                                step="60"
                                value="{{ $selectedSelesai }}"
                                required
                                data-pj-end
                                class="form-input @error('jam_selesai_baru') form-input-error @enderror"
                            >
                            @error('jam_selesai_baru')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div data-pj-warning class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"></div>

                    <div>
                        <label for="temp-alasan" class="form-label">Alasan Perubahan <span class="text-rose-600">*</span></label>
                        <textarea
                            id="temp-alasan"
                            name="alasan"
                            rows="3"
                            required
                            placeholder="Contoh: Arahan dosen pengampu pindah ke ruang berkapasitas lebih besar / menyesuaikan jadwal praktikum..."
                            class="form-input @error('alasan') form-input-error @enderror"
                        >{{ old('alasan') }}</textarea>
                        @error('alasan')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-lg bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
                        Perubahan ini <strong>hanya berlaku pada tanggal terpilih</strong> dan tidak mengubah jadwal utama minggu berikutnya.
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ $ketersediaanUrl }}" class="text-center text-xs font-semibold text-[#275dad] hover:underline sm:text-left">
                            ← Cek ruang kosong dulu
                        </a>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row">
                            <a href="{{ $mataKuliahUrl }}" class="btn-secondary">Kembali</a>
                            <button type="submit" data-pj-submit class="btn-primary px-6">
                                Simpan Perubahan Sementara
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        {{-- Kolom Kanan: Ringkasan Pertemuan Asal --}}
        <aside class="space-y-4 lg:col-span-4">
            <div class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-[#14274e]">Pertemuan Asal</h3>
                    <x-status-badge :status="$jenisKegiatan" size="xs" />
                </div>

                <dl class="mt-4 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Mata Kuliah</dt>
                        <dd class="text-right font-bold text-slate-900">{{ $mkKode ? "{$mkKode} — " : '' }}{{ $mkNama }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-slate-100 pt-2.5">
                        <dt class="text-slate-500">Kelas / Paralel</dt>
                        <dd class="text-right font-semibold text-slate-900">{{ $kelasNama }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-slate-100 pt-2.5">
                        <dt class="text-slate-500">Ruangan Asal</dt>
                        <dd class="text-right font-semibold text-slate-900">{{ $ruanganAsal }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-slate-100 pt-2.5">
                        <dt class="text-slate-500">Tanggal Asal</dt>
                        <dd class="text-right font-semibold text-slate-900">{{ $tanggalAsal }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-slate-100 pt-2.5">
                        <dt class="text-slate-500">Waktu Asal</dt>
                        <dd class="text-right font-semibold text-slate-900">{{ $jamAsal }}</dd>
                    </div>
                </dl>

                @if ($jenisKegiatan === 'kuliah' && $durasiTeoriMenit)
                    <p class="mt-4 rounded-lg bg-[#eef4fc] px-3 py-2 text-[11px] leading-relaxed text-[#14274e]">
                        <strong>Acuan durasi teori (FR-05):</strong> {{ $mkSks }} SKS = {{ $durasiTeoriMenit }} menit (50 menit per SKS).
                    </p>
                @elseif ($jenisKegiatan === 'praktikum')
                    <p class="mt-4 rounded-lg bg-purple-50 px-3 py-2 text-[11px] leading-relaxed text-purple-900">
                        <strong>Acuan praktikum (FR-05):</strong> Jam mulai dan selesai diisi manual sesuai koordinasi asisten praktikum dalam jam operasional 06.00–18.00 WITA.
                    </p>
                @endif
            </div>
        </aside>
    </div>
@endsection
