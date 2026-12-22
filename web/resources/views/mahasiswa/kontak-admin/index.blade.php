@extends('layouts.app')

@section('title', 'Kontak Admin Prodi')
@section('header', 'Kontak Admin Prodi')
@section('subheader', 'Laporkan penugasan PJ yang keliru atau sampaikan kendala terkait penugasan kelas (FR-01)')

@php
    use Illuminate\Support\Facades\Route;

    $penugasanAktifList = collect($penugasanAktifList ?? []);
    $laporanSaya = collect($laporanSaya ?? []);

    $storeAction = $action ?? (
        Route::has('mahasiswa.kontak-admin.store')
            ? route('mahasiswa.kontak-admin.store')
            : url('/mahasiswa/kontak-admin')
    );
@endphp

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Kolom Kiri: Form Laporan ke Admin Prodi (tabel kontak_admin) --}}
        <section class="lg:col-span-7">
            <div class="card p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-[#14274e]">Kirim Laporan ke Admin Prodi</h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        Jika terdapat penugasan PJ yang keliru (misalnya salah kelas atau bukan PJ kelas sebenarnya), kirim laporan di sini agar Admin Prodi dapat memeriksa dan mencabut penugasan terkait.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mt-4">
                        <x-alert type="error" title="Laporan belum dapat dikirim" :dismissible="false">
                            {{ $errors->first() }}
                        </x-alert>
                    </div>
                @endif

                <form method="POST" action="{{ $storeAction }}" class="mt-5 space-y-4" novalidate>
                    @csrf

                    <div>
                        <label for="kontak-penugasan" class="form-label">
                            Penugasan PJ Terkait <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <select
                            id="kontak-penugasan"
                            name="penugasan_id"
                            class="form-input @error('penugasan_id') form-input-error @enderror"
                        >
                            <option value="">-- Pilih kelas / penugasan PJ jika relevan --</option>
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
                        </select>
                        @error('penugasan_id')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kontak-pesan" class="form-label">Pesan / Uraian Laporan <span class="text-rose-600">*</span></label>
                        <textarea
                            id="kontak-pesan"
                            name="pesan"
                            rows="5"
                            required
                            placeholder="Jelaskan detail penugasan PJ yang keliru (nama mata kuliah, kelas/paralel, dan alasan koreksi)..."
                            class="form-input @error('pesan') form-input-error @enderror"
                        >{{ old('pesan') }}</textarea>
                        @error('pesan')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="btn-primary px-6">
                            Kirim Laporan
                        </button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Kolom Kanan: Riwayat Laporan Saya --}}
        <section class="lg:col-span-5">
            <div class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-[#14274e]">Laporan Saya ({{ $laporanSaya->count() }})</h2>
                    <p class="text-xs text-slate-500">Status penanganan laporan oleh Admin Prodi</p>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($laporanSaya as $laporan)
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
                    @empty
                        <div class="px-5 py-10 text-center text-xs text-slate-500">
                            Belum ada laporan yang dikirim ke Admin Prodi.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
@endsection
