@extends('layouts.app')

@section('title', 'Ajukan Peminjaman Ruangan')
@section('header', 'Ajukan Peminjaman Ruangan')
@section('subheader', 'Formulir peminjaman ruangan umum S1 Teknologi Informasi (WITA)')

@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $pemohonNama = $user?->name ?? ($previewUserName ?? 'Mahasiswa');
    $pemohonNim = $user?->username ?? ($previewUserNim ?? '-');

    $ruangans = collect($ruangans ?? []);
    $selectedRoomId = old('ruangan_id', request('ruangan_id', ''));
    $selectedTanggal = old('tanggal', request('tanggal', now('Asia/Makassar')->toDateString()));
    $selectedJamMulai = old('jam_mulai', request('jam_mulai', '08:00'));
    $selectedJamSelesai = old('jam_selesai', request('jam_selesai', '10:00'));

    $storeAction = $action ?? (
        Route::has('mahasiswa.peminjaman.store')
            ? route('mahasiswa.peminjaman.store')
            : url('/mahasiswa/peminjaman')
    );
    $indexUrl = Route::has('mahasiswa.peminjaman.index') ? route('mahasiswa.peminjaman.index') : url('/mahasiswa/peminjaman');
    $ketersediaanUrl = Route::has('mahasiswa.ketersediaan.index') ? route('mahasiswa.ketersediaan.index') : url('/mahasiswa/ketersediaan');
@endphp

@section('header-actions')
    <a href="{{ $indexUrl }}" class="btn-secondary">
        Daftar Peminjaman
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Formulir Pengajuan Peminjaman (Gambar 10 Formulir A & FR-09) --}}
        <section class="lg:col-span-8">
            <div class="card p-6 sm:p-7">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-[#14274e] sm:text-lg">
                        Formulir Pengajuan Peminjaman Ruangan
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Untuk keperluan kegiatan mahasiswa di luar jadwal mata kuliah. Pengajuan berstatus <strong>Menunggu</strong> belum mengunci ruangan hingga disetujui Admin Prodi.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mt-5">
                        <x-alert type="error" title="Pengajuan belum dapat disimpan" :dismissible="false">
                            <p>{{ $errors->first() }}</p>
                            <a href="{{ $ketersediaanUrl }}" class="mt-2 inline-flex font-semibold text-rose-800 underline hover:text-rose-950">
                                Lihat jam kosong lainnya →
                            </a>
                        </x-alert>
                    </div>
                @endif

                <form method="POST" action="{{ $storeAction }}" data-booking-form class="mt-6 space-y-5" novalidate>
                    @csrf

                    {{-- Identitas Pemohon Otomatis dari Akun Login (FR-09) --}}
                    <div class="grid grid-cols-1 gap-4 rounded-xl border border-blue-100 bg-[#eef4fc] p-4 sm:grid-cols-2">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Nama Pemohon</p>
                            <p class="mt-0.5 text-sm font-bold text-[#14274e]">{{ $pemohonNama }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">NIM</p>
                            <p class="mt-0.5 text-sm font-bold text-[#14274e]">{{ $pemohonNim }}</p>
                        </div>
                    </div>

                    {{-- Pilihan Ruangan --}}
                    <div>
                        <label for="booking-ruangan" class="form-label">Ruangan <span class="text-rose-600">*</span></label>
                        <select
                            id="booking-ruangan"
                            name="ruangan_id"
                            required
                            data-booking-room
                            class="form-input @error('ruangan_id') form-input-error @enderror"
                        >
                            <option value="">-- Pilih Ruangan Aktif --</option>
                            @foreach ($ruangans as $room)
                                @php
                                    $rId = data_get($room, 'id');
                                    $rNama = data_get($room, 'nama');
                                    $rJenis = data_get($room, 'jenis', 'kelas');
                                    $rKapasitas = data_get($room, 'kapasitas', 0);
                                    $rKomputer = (int) data_get($room, 'jumlah_komputer', 0);
                                    $rAktif = (bool) data_get($room, 'is_aktif', true);
                                @endphp
                                @if ($rAktif)
                                    <option
                                        value="{{ $rId }}"
                                        data-room-jenis="{{ $rJenis }}"
                                        @selected((string) $selectedRoomId === (string) $rId)
                                    >
                                        {{ $rNama }} ({{ $rJenis === 'laboratorium' ? 'Lab' : 'Kelas' }} · {{ $rKapasitas }} org{{ $rKomputer > 0 ? " · {$rKomputer} PC" : '' }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        @error('ruangan_id')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tanggal, Jam Mulai, Jam Selesai (WITA) --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="booking-tanggal" class="form-label">Tanggal (WITA) <span class="text-rose-600">*</span></label>
                            <input
                                id="booking-tanggal"
                                name="tanggal"
                                type="date"
                                value="{{ $selectedTanggal }}"
                                required
                                data-booking-date
                                class="form-input @error('tanggal') form-input-error @enderror"
                            >
                            @error('tanggal')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-mulai" class="form-label">Jam Mulai <span class="text-rose-600">*</span></label>
                            <input
                                id="booking-mulai"
                                name="jam_mulai"
                                type="time"
                                min="06:00"
                                max="18:00"
                                step="60"
                                value="{{ $selectedJamMulai }}"
                                required
                                data-booking-start
                                class="form-input @error('jam_mulai') form-input-error @enderror"
                            >
                            @error('jam_mulai')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-selesai" class="form-label">Jam Selesai <span class="text-rose-600">*</span></label>
                            <input
                                id="booking-selesai"
                                name="jam_selesai"
                                type="time"
                                min="06:00"
                                max="18:00"
                                step="60"
                                value="{{ $selectedJamSelesai }}"
                                required
                                data-booking-end
                                class="form-input @error('jam_selesai') form-input-error @enderror"
                            >
                            @error('jam_selesai')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Peringatan validasi client-side WITA / Sabtu / Minggu --}}
                    <div data-booking-warning class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"></div>

                    {{-- Keperluan --}}
                    <div>
                        <label for="booking-keperluan" class="form-label">Keperluan Peminjaman <span class="text-rose-600">*</span></label>
                        <textarea
                            id="booking-keperluan"
                            name="keperluan"
                            rows="4"
                            required
                            placeholder="Tuliskan kegiatan dan alasan penggunaan ruangan secara jelas (mis. Diskusi kelompok proyek MPTI, latihan presentasi lomba, rapat kepanitiaan)..."
                            class="form-input @error('keperluan') form-input-error @enderror"
                        >{{ old('keperluan') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">
                            Keperluan dan identitas Anda hanya dapat dilihat oleh Anda sendiri dan Admin Prodi (tidak ditampilkan pada kalender bersama).
                        </p>
                        @error('keperluan')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2.5 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ $ketersediaanUrl }}" class="text-center text-xs font-semibold text-[#275dad] hover:underline sm:text-left">
                            ← Cek ketersediaan slot kosong dulu
                        </a>

                        <div class="flex flex-col-reverse gap-2 sm:flex-row">
                            <a href="{{ $indexUrl }}" class="btn-secondary">Batal</a>
                            <button type="submit" data-booking-submit class="btn-primary px-6">
                                Ajukan Peminjaman
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        {{-- Kolom Kanan: Panduan Aturan Peminjaman (FR-02, FR-09, FR-10, FR-11) --}}
        <aside class="space-y-4 lg:col-span-4">
            <div class="card p-5">
                <h3 class="text-sm font-bold text-[#14274e]">Ketentuan Peminjaman Umum</h3>
                <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-slate-600">
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#275dad]"></span>
                        <span><strong>Jam operasional WITA:</strong> Senin–Jumat 06.00–18.00 (semua ruang), Sabtu 06.00–18.00 (khusus laboratorium), Minggu tutup.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#275dad]"></span>
                        <span><strong>Status Menunggu:</strong> Pengajuan yang belum diproses admin belum mengunci ruangan.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#275dad]"></span>
                        <span><strong>Pembatalan mandiri:</strong> Dapat dilakukan sebelum jam mulai tiba untuk peminjaman berstatus Menunggu atau Disetujui.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#275dad]"></span>
                        <span><strong>Surat Ketua Prodi:</strong> Tidak wajib untuk semua kegiatan dan tidak ada fitur unggah surat. Jika diperlukan, verifikasi dilakukan oleh Admin Prodi di luar aplikasi untuk melindungi jadwal dari pengalihan kelas.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950">
                <p class="font-bold">Catatan Khusus</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-4">
                    <li>Untuk memindahkan jadwal kuliah/praktikum, PJ aktif menggunakan menu <strong>Mata Kuliah Saya</strong> (bukan formulir ini).</li>
                    <li>Peminjaman atas nama <strong>HMTI</strong> diurus langsung ke Program Studi di luar aplikasi.</li>
                </ul>
            </div>
        </aside>
    </div>
@endsection
