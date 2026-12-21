@extends('layouts.app')

@section('title', 'Daftar Ruangan')
@section('header', 'Daftar Ruangan')
@section('subheader', '8 ruangan Program Studi S1 Teknologi Informasi · Jam operasional WITA')

@php
    use Illuminate\Support\Facades\Route;

    $ruangans = collect($ruangans ?? []);
    $daftarFasilitas = collect($daftarFasilitas ?? [
        'TV',
        'AC',
        'Kursi Lipat',
        'Meja Dosen',
        'Papan Tulis',
    ]);

    $filterQ = request('q', '');
    $filterJenis = request('jenis', '');
    $filterKapasitas = request('kapasitas_min', '');
    $filterFasilitas = (array) request('fasilitas', []);
    $filterKomputer = (bool) request('komputer', false);

    $hasActiveFilter = $filterQ !== '' || $filterJenis !== '' || $filterKapasitas !== '' || count($filterFasilitas) > 0 || $filterKomputer;

    $indexUrl = Route::has('mahasiswa.ruangan.index') ? route('mahasiswa.ruangan.index') : url('/mahasiswa/ruangan');
    $jadwalBaseUrl = Route::has('mahasiswa.jadwal.index') ? route('mahasiswa.jadwal.index') : url('/mahasiswa/jadwal');
    $ketersediaanBaseUrl = Route::has('mahasiswa.ketersediaan.index') ? route('mahasiswa.ketersediaan.index') : url('/mahasiswa/ketersediaan');
    $isSabtu = now('Asia/Makassar')->isSaturday();
@endphp

@section('header-actions')
    <a href="{{ $ketersediaanBaseUrl }}" class="btn-primary hidden sm:inline-flex">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
        Cek Ketersediaan
    </a>
@endsection

@section('content')
    <div class="space-y-5">
        {{-- Banner Ringkas Jam Operasional WITA (FR-02) --}}
        <section class="flex flex-col justify-between gap-3 rounded-xl border border-blue-200/70 bg-[#eaf1fb] px-5 py-4 text-xs text-slate-700 sm:flex-row sm:items-center sm:text-sm">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#14274e] text-white" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-[#14274e]">Jam Operasional Ruangan (WITA)</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600">
                        <strong>Senin–Jumat:</strong> 06.00–18.00 (semua ruang) ·
                        <strong>Sabtu:</strong> 06.00–18.00 (khusus laboratorium; A12–A16 digunakan mahasiswa magister) ·
                        <strong>Minggu:</strong> Tutup.
                    </p>
                </div>
            </div>
        </section>

        {{-- Bar Pencarian & Filter (sesuai Gambar 9 & FR-02) --}}
        <section class="card p-5" aria-label="Filter ruangan">
            <form method="GET" action="{{ $indexUrl }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label for="q" class="form-label">Cari Nama atau Kode Ruangan</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                            </span>
                            <input
                                id="q"
                                name="q"
                                type="search"
                                value="{{ $filterQ }}"
                                placeholder="Contoh: A14, Big Data, Komputer Dasar..."
                                class="form-input pl-10"
                            >
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <label for="jenis" class="form-label">Jenis Ruangan</label>
                        <select id="jenis" name="jenis" class="form-input">
                            <option value="">Semua Jenis</option>
                            <option value="kelas" @selected($filterJenis === 'kelas')>Ruang Kelas (A12–A16)</option>
                            <option value="laboratorium" @selected($filterJenis === 'laboratorium')>Laboratorium</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="kapasitas_min" class="form-label">Kapasitas Min.</label>
                        <input
                            id="kapasitas_min"
                            name="kapasitas_min"
                            type="number"
                            min="1"
                            max="200"
                            value="{{ $filterKapasitas }}"
                            placeholder="Mis. 45"
                            class="form-input"
                        >
                    </div>

                    <div class="flex items-end gap-2 md:col-span-2">
                        <button type="submit" class="btn-primary w-full">
                            Terapkan Filter
                        </button>
                    </div>
                </div>

                {{-- Filter Fasilitas + Komputer --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-slate-600">Fasilitas:</span>

                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition {{ $filterKomputer ? 'border-[#275dad] bg-[#eef4fc] text-[#14274e]' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                            <input
                                type="checkbox"
                                name="komputer"
                                value="1"
                                @checked($filterKomputer)
                                class="h-3.5 w-3.5 rounded border-slate-300 text-[#14274e] focus:ring-[#275dad]"
                            >
                            <span>Komputer</span>
                        </label>

                        @foreach ($daftarFasilitas as $fasilitasItem)
                            @php
                                $fasNama = is_string($fasilitasItem) ? $fasilitasItem : data_get($fasilitasItem, 'nama');
                                $fasValue = is_string($fasilitasItem) ? $fasilitasItem : (data_get($fasilitasItem, 'id') ?? $fasNama);
                                $checked = in_array((string) $fasValue, array_map('strval', $filterFasilitas), true)
                                    || in_array((string) $fasNama, array_map('strval', $filterFasilitas), true);
                            @endphp
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition {{ $checked ? 'border-[#275dad] bg-[#eef4fc] text-[#14274e]' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                                <input
                                    type="checkbox"
                                    name="fasilitas[]"
                                    value="{{ $fasValue }}"
                                    @checked($checked)
                                    class="h-3.5 w-3.5 rounded border-slate-300 text-[#14274e] focus:ring-[#275dad]"
                                >
                                <span>{{ $fasNama }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if ($hasActiveFilter)
                        <a href="{{ $indexUrl }}" class="text-xs font-semibold text-rose-600 hover:underline">
                            Reset Filter
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Jumlah Hasil --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <p>
                Menampilkan <span class="font-bold text-slate-800">{{ $ruangans->count() }}</span> ruangan yang sesuai filter.
            </p>
            <p class="hidden sm:block">Pastikan mengecek jadwal/ketersediaan sebelum mengajukan peminjaman.</p>
        </div>

        {{-- Daftar Kartu Ruangan (FR-02: tanpa lokasi, gedung, lantai, atau foto) --}}
        @if ($ruangans->isNotEmpty())
            <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="Kartu daftar ruangan">
                @foreach ($ruangans as $ruangan)
                    @php
                        $id = data_get($ruangan, 'id');
                        $nama = data_get($ruangan, 'nama');
                        $kode = data_get($ruangan, 'kode');
                        $jenis = data_get($ruangan, 'jenis', 'kelas');
                        $kapasitas = (int) data_get($ruangan, 'kapasitas', 0);
                        $jumlahKomputer = (int) data_get($ruangan, 'jumlah_komputer', 0);
                        $isAktif = (bool) data_get($ruangan, 'is_aktif', true);
                        $fasilitasList = collect(data_get($ruangan, 'fasilitas', []))
                            ->map(fn ($f) => is_string($f) ? $f : data_get($f, 'nama'))
                            ->filter()
                            ->values();

                        $jenisLabel = $jenis === 'laboratorium' ? 'Laboratorium' : 'Ruang Kelas';
                        $detailUrl = Route::has('mahasiswa.ruangan.show')
                            ? route('mahasiswa.ruangan.show', $id)
                            : url("/mahasiswa/ruangan/{$id}");
                        $lihatJadwalUrl = $jadwalBaseUrl . '?ruangan_id=' . urlencode((string) $id);
                        $cekKetersediaanUrl = $ketersediaanBaseUrl . '?ruangan_id=' . urlencode((string) $id);
                    @endphp

                    <article class="card flex flex-col justify-between p-5 transition hover:border-[#275dad]/50 hover:shadow-md {{ ! $isAktif ? 'opacity-80' : '' }}">
                        <div>
                            {{-- Header Kartu --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $jenis === 'laboratorium' ? 'bg-purple-50 text-purple-800 ring-1 ring-inset ring-purple-200' : 'bg-[#eef4fc] text-[#14274e] ring-1 ring-inset ring-blue-200' }}">
                                        {{ $jenisLabel }}
                                    </span>
                                    <h2 class="mt-2 text-base font-bold text-[#14274e]">
                                        {{ $nama }}
                                    </h2>
                                    @if ($kode && strcasecmp((string) $kode, (string) $nama) !== 0)
                                        <p class="text-xs font-medium text-slate-500">Kode: {{ $kode }}</p>
                                    @endif
                                </div>

                                <x-status-badge :status="$isAktif ? 'aktif' : 'nonaktif'" size="xs" />
                            </div>

                            {{-- Metrik Kapasitas & Komputer --}}
                            <div class="mt-4 grid grid-cols-2 gap-2.5 rounded-lg bg-slate-50 p-3 text-xs">
                                <div>
                                    <p class="text-slate-500">Kapasitas</p>
                                    <p class="mt-0.5 font-bold text-slate-900">{{ $kapasitas }} orang</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Komputer</p>
                                    <p class="mt-0.5 font-bold text-slate-900">
                                        {{ $jumlahKomputer > 0 ? "{$jumlahKomputer} unit" : 'Tidak ada' }}
                                    </p>
                                </div>
                            </div>

                            {{-- Fasilitas Utama (tanpa menyalin fasilitas kelas ke lab) --}}
                            <div class="mt-4">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Fasilitas Utama</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @if ($jumlahKomputer > 0)
                                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#14274e] ring-1 ring-inset ring-blue-200/70">
                                            {{ $jumlahKomputer }} Komputer
                                        </span>
                                    @endif

                                    @foreach ($fasilitasList->take(4) as $fas)
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                            {{ $fas }}
                                        </span>
                                    @endforeach

                                    @if ($fasilitasList->count() > 4)
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                            +{{ $fasilitasList->count() - 4 }} lainnya
                                        </span>
                                    @endif

                                    @if ($jumlahKomputer === 0 && $fasilitasList->isEmpty())
                                        <span class="text-xs text-slate-400">Belum ada fasilitas tambahan tercatat</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Keterangan khusus Sabtu untuk ruang kelas A12–A16 (FR-02) --}}
                            @if ($jenis === 'kelas' && $isSabtu)
                                <div class="mt-3 rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-[11px] font-medium text-slate-700">
                                    Sabtu: Ruangan digunakan untuk perkuliahan mahasiswa magister.
                                </div>
                            @endif
                        </div>

                        {{-- 3 Tombol Aksi FR-02 --}}
                        <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4">
                            <a href="{{ $detailUrl }}" class="btn-secondary px-2 py-2 text-center text-xs">
                                Lihat Detail
                            </a>
                            <a href="{{ $lihatJadwalUrl }}" class="btn-secondary px-2 py-2 text-center text-xs">
                                Lihat Jadwal
                            </a>
                            @if ($isAktif)
                                <a href="{{ $cekKetersediaanUrl }}" class="btn-primary px-2 py-2 text-center text-xs">
                                    Ketersediaan
                                </a>
                            @else
                                <span class="inline-flex cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-2 py-2 text-center text-xs font-semibold text-slate-500">
                                    Nonaktif
                                </span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="card px-6 py-12 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-base font-bold text-[#14274e]">Tidak ada ruangan yang cocok</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Coba kurangi filter fasilitas, turunkan kapasitas minimum, atau hapus kata kunci pencarian.
                </p>
                @if ($hasActiveFilter)
                    <div class="mt-5">
                        <a href="{{ $indexUrl }}" class="btn-secondary">Reset Semua Filter</a>
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
