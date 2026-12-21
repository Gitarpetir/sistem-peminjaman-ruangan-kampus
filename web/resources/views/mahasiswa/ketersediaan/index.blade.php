@extends('layouts.app')

@section('title', 'Cek Ketersediaan Ruangan')
@section('header', 'Cek Ketersediaan Ruangan')
@section('subheader', 'Cari ruangan aktif yang kosong sepanjang waktu yang Anda butuhkan (WITA)')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Route;

    $actionUrl = Route::has('mahasiswa.ketersediaan.index') ? route('mahasiswa.ketersediaan.index') : url('/mahasiswa/ketersediaan');
    $bookingBaseUrl = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : url('/mahasiswa/peminjaman');
    $jadwalBaseUrl = Route::has('mahasiswa.jadwal.index') ? route('mahasiswa.jadwal.index') : url('/mahasiswa/jadwal');

    $tanggal = request('tanggal', $selectedDate ?? now('Asia/Makassar')->toDateString());
    $jamMulai = request('jam_mulai', $selectedStartTime ?? '08:00');
    $jamSelesai = request('jam_selesai', $selectedEndTime ?? '10:00');
    $kapasitasMin = request('kapasitas_min', '');
    $jenisFilter = request('jenis', '');
    $selectedRoomId = request('ruangan_id', '');

    try {
        $carbonDate = Carbon::parse($tanggal, 'Asia/Makassar')->locale('id');
    } catch (\Throwable) {
        $carbonDate = now('Asia/Makassar')->locale('id');
    }

    $isMinggu = $carbonDate->isSunday();
    $isSabtu = $carbonDate->isSaturday();

    $availableRooms = collect($availableRooms ?? []);
    $allRooms = collect($ruangans ?? []);
    $timelineSlots = collect($timelineSlots ?? []);
    $focusedRoom = $focusedRoom
        ?? ($selectedRoomId !== '' ? $allRooms->first(fn ($r) => (string) data_get($r, 'id') === (string) $selectedRoomId) : null)
        ?? $availableRooms->first()
        ?? $allRooms->first();
@endphp

@section('content')
    <div class="space-y-5">
        {{-- Formulir Pencarian Waktu & Filter (FR-04) --}}
        <section class="card p-5" aria-label="Formulir cek ketersediaan ruangan">
            <form
                method="GET"
                action="{{ $actionUrl }}"
                data-availability-form
                class="space-y-4"
            >
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-3">
                        <label for="avail-tanggal" class="form-label">Tanggal (WITA)</label>
                        <input
                            id="avail-tanggal"
                            name="tanggal"
                            type="date"
                            value="{{ $carbonDate->toDateString() }}"
                            required
                            data-availability-date
                            class="form-input @error('tanggal') form-input-error @enderror"
                        >
                        @error('tanggal')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="avail-mulai" class="form-label">Jam Mulai</label>
                        <input
                            id="avail-mulai"
                            name="jam_mulai"
                            type="time"
                            min="06:00"
                            max="18:00"
                            step="60"
                            value="{{ $jamMulai }}"
                            required
                            data-availability-start
                            class="form-input @error('jam_mulai') form-input-error @enderror"
                        >
                        @error('jam_mulai')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="avail-selesai" class="form-label">Jam Selesai</label>
                        <input
                            id="avail-selesai"
                            name="jam_selesai"
                            type="time"
                            min="06:00"
                            max="18:00"
                            step="60"
                            value="{{ $jamSelesai }}"
                            required
                            data-availability-end
                            class="form-input @error('jam_selesai') form-input-error @enderror"
                        >
                        @error('jam_selesai')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="avail-jenis" class="form-label">Jenis Ruangan</label>
                        <select id="avail-jenis" name="jenis" class="form-input">
                            <option value="">Semua Jenis</option>
                            <option value="kelas" @selected($jenisFilter === 'kelas')>Ruang Kelas</option>
                            <option value="laboratorium" @selected($jenisFilter === 'laboratorium')>Laboratorium</option>
                        </select>
                    </div>

                    <div class="lg:col-span-1">
                        <label for="avail-kapasitas" class="form-label">Min. Org</label>
                        <input
                            id="avail-kapasitas"
                            name="kapasitas_min"
                            type="number"
                            min="1"
                            max="200"
                            value="{{ $kapasitasMin }}"
                            placeholder="40"
                            class="form-input"
                        >
                    </div>

                    <div class="flex items-end lg:col-span-2">
                        <button type="submit" data-availability-submit class="btn-primary w-full">
                            Cari Ruang
                        </button>
                    </div>
                </div>

                @if ($selectedRoomId !== '')
                    <input type="hidden" name="ruangan_id" value="{{ $selectedRoomId }}">
                @endif

                {{-- Peringatan Validasi Waktu Client-Side (Minggu / Sabtu / Jam Operasional) --}}
                <div data-availability-warning class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"></div>
                <div data-availability-saturday-note class="{{ $isSabtu ? '' : 'hidden' }} rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-xs text-slate-700">
                    <strong>Catatan Hari Sabtu:</strong> Ruang kelas A12–A16 diblokir otomatis dengan keterangan <em>“Ruangan digunakan untuk perkuliahan mahasiswa magister.”</em> Hanya laboratorium yang aktif dan kosong sepanjang waktu diminta yang dapat dipilih.
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                    <span>Jam operasional: <strong>06.00–18.00 WITA</strong> (mendukung menit, mis. 08.00–09.40).</span>
                    <span>Pengajuan berstatus <strong>Menunggu</strong> belum mengunci ruangan.</span>
                </div>
            </form>
        </section>

        {{-- Jika Hari Minggu (FR-04: tidak dapat dipilih untuk peminjaman) --}}
        @if ($isMinggu)
            <section class="card p-8 text-center">
                <x-status-badge status="diblokir" label="Hari Minggu · Tutup" />
                <h2 class="mt-3 text-lg font-bold text-[#14274e]">Hari Minggu Tidak Dapat Dipilih</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Seluruh ruangan Prodi S1 Teknologi Informasi tutup pada hari Minggu. Silakan pilih tanggal pada hari Senin sampai Sabtu.
                </p>
            </section>
        @else
            {{-- Layout 2 Kolom sesuai Gambar 9: Hasil Ruangan Tersedia (Kiri) + Timeline Ketersediaan Ruangan (Kanan) --}}
            <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- Kolom Kiri: Daftar Ruangan Aktif yang Tersedia Sepanjang Rentang Waktu --}}
                <div class="space-y-3 lg:col-span-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#14274e]">
                            Ruangan Tersedia ({{ $availableRooms->count() }})
                        </h2>
                        <span class="text-xs font-medium text-slate-500">
                            {{ $carbonDate->translatedFormat('d M Y') }} · {{ str_replace(':', '.', $jamMulai) }}–{{ str_replace(':', '.', $jamSelesai) }} WITA
                        </span>
                    </div>

                    @forelse ($availableRooms as $room)
                        @php
                            $rId = data_get($room, 'id');
                            $rNama = data_get($room, 'nama');
                            $rJenis = data_get($room, 'jenis', 'kelas');
                            $rKapasitas = (int) data_get($room, 'kapasitas', 0);
                            $rKomputer = (int) data_get($room, 'jumlah_komputer', 0);
                            $rFasilitas = collect(data_get($room, 'fasilitas', []))
                                ->map(fn ($f) => is_string($f) ? $f : data_get($f, 'nama'))
                                ->filter()
                                ->values();
                            $isSelected = $focusedRoom && (string) data_get($focusedRoom, 'id') === (string) $rId;

                            $bookingPrefillUrl = $bookingBaseUrl . '?' . http_build_query([
                                'ruangan_id' => $rId,
                                'tanggal' => $carbonDate->toDateString(),
                                'jam_mulai' => $jamMulai,
                                'jam_selesai' => $jamSelesai,
                            ]);

                            $focusUrl = $actionUrl . '?' . http_build_query(array_filter([
                                'tanggal' => $carbonDate->toDateString(),
                                'jam_mulai' => $jamMulai,
                                'jam_selesai' => $jamSelesai,
                                'jenis' => $jenisFilter,
                                'kapasitas_min' => $kapasitasMin,
                                'ruangan_id' => $rId,
                            ]));
                        @endphp

                        <article class="card p-4 transition {{ $isSelected ? 'border-[#275dad] ring-2 ring-[#275dad]/20' : 'hover:border-slate-300' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <a href="{{ $focusUrl }}" class="text-sm font-bold text-[#14274e] hover:underline">
                                        {{ $rNama }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $rJenis === 'laboratorium' ? 'Laboratorium' : 'Ruang Kelas' }} · Kapasitas {{ $rKapasitas }} orang
                                        @if ($rKomputer > 0)
                                            · {{ $rKomputer }} komputer
                                        @endif
                                    </p>
                                </div>
                                <x-status-badge status="kosong" label="Tersedia" size="xs" />
                            </div>

                            @if ($rFasilitas->isNotEmpty() || $rKomputer > 0)
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @if ($rKomputer > 0)
                                        <span class="rounded bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#14274e]">
                                            {{ $rKomputer }} Komputer
                                        </span>
                                    @endif
                                    @foreach ($rFasilitas->take(4) as $fas)
                                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ $fas }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            {{-- FR-04: Tombol Ajukan Peminjaman mengisi otomatis ruangan, tanggal, dan waktu ke FR-09 --}}
                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <a href="{{ $focusUrl }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                                    Lihat Slot Harian
                                </a>
                                <a href="{{ $bookingPrefillUrl }}" class="btn-primary px-3 py-1.5 text-xs">
                                    Ajukan Peminjaman
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="card p-6 text-center">
                            <p class="text-sm font-bold text-[#14274e]">Tidak ada ruangan kosong pada rentang ini</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                Seluruh ruangan aktif sesuai filter sudah terisi atau diblokir pada pukul {{ str_replace(':', '.', $jamMulai) }}–{{ str_replace(':', '.', $jamSelesai) }} WITA. Coba geser jam atau kurangi filter.
                            </p>
                        </div>
                    @endforelse
                </div>

                {{-- Kolom Kanan: Timeline Ketersediaan Ruangan Terpilih (06.00–18.00 WITA, Gambar 9) --}}
                <div class="lg:col-span-7">
                    <div class="card overflow-hidden">
                        <div class="flex flex-col justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
                            <div>
                                <h2 class="text-sm font-bold text-[#14274e] sm:text-base">
                                    Jadwal &amp; Ketersediaan: {{ data_get($focusedRoom, 'nama', 'Pilih Ruangan') }}
                                </h2>
                                <p class="text-xs text-slate-500">
                                    {{ $carbonDate->translatedFormat('l, d F Y') }} · Jam Operasional 06.00 – 18.00 WITA
                                </p>
                            </div>
                            @if ($focusedRoom)
                                <a href="{{ $jadwalBaseUrl }}?ruangan_id={{ urlencode((string) data_get($focusedRoom, 'id')) }}&tanggal={{ urlencode($carbonDate->toDateString()) }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                                    Buka Kalender Penuh
                                </a>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/80 px-5 py-2.5 text-xs">
                            <x-status-badge status="kosong" label="Kosong / Tersedia" size="xs" />
                            <x-status-badge status="kuliah" label="Terisi (Kuliah/Praktikum)" size="xs" />
                            <x-status-badge status="peminjaman" label="Terisi (Peminjaman)" size="xs" />
                            <x-status-badge status="diblokir" label="Diblokir / Tutup" size="xs" />
                        </div>

                        <div class="divide-y divide-slate-100 p-4 sm:p-5">
                            @if ($focusedRoom && $isSabtu && data_get($focusedRoom, 'jenis') === 'kelas')
                                <div class="rounded-xl border border-slate-300 bg-slate-100 p-5 text-center">
                                    <x-status-badge status="diblokir" label="Diblokir Sepanjang Sabtu" />
                                    <p class="mt-2.5 text-sm font-semibold text-slate-800">
                                        Ruangan digunakan untuk perkuliahan mahasiswa magister.
                                    </p>
                                    <p class="mt-1 text-xs text-slate-600">
                                        Pada hari Sabtu, silakan pilih salah satu dari ketiga laboratorium yang kosong pukul 06.00–18.00 WITA.
                                    </p>
                                </div>
                            @elseif ($timelineSlots->isNotEmpty())
                                @foreach ($timelineSlots as $slot)
                                    @php
                                        $slotStatus = (string) data_get($slot, 'status', 'kosong');
                                        $slotMulai = data_get($slot, 'jam_mulai');
                                        $slotSelesai = data_get($slot, 'jam_selesai');
                                        $slotLabel = data_get($slot, 'label');
                                        $slotHasPending = (bool) data_get($slot, 'has_pending', false);

                                        $slotStyle = match ($slotStatus) {
                                            'kuliah' => 'border-blue-200 bg-blue-50 text-blue-950',
                                            'praktikum' => 'border-purple-200 bg-purple-50 text-purple-950',
                                            'perubahan_sementara' => 'border-orange-200 bg-orange-50 text-orange-950',
                                            'peminjaman' => 'border-amber-200 bg-amber-50 text-amber-950',
                                            'diblokir' => 'border-slate-300 bg-slate-100 text-slate-700',
                                            default => 'border-emerald-200 bg-emerald-50/70 text-emerald-950',
                                        };
                                    @endphp
                                    <div class="flex flex-col gap-2 py-2.5 sm:flex-row sm:items-center">
                                        <div class="w-32 shrink-0 text-xs font-bold text-slate-600">
                                            {{ $slotMulai }} – {{ $slotSelesai }} WITA
                                        </div>
                                        <div class="flex flex-1 flex-wrap items-center justify-between gap-2 rounded-lg border px-3.5 py-2.5 text-xs {{ $slotStyle }}">
                                            <div>
                                                <span class="font-bold">{{ $slotLabel ?: ($slotStatus === 'kosong' ? 'Kosong / Tersedia' : 'Terisi') }}</span>
                                                @if ($slotHasPending && $slotStatus === 'kosong')
                                                    <span class="ml-1.5 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-900">
                                                        Ada pengajuan Menunggu (belum terkunci)
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($slotStatus === 'kosong' && $focusedRoom)
                                                <a
                                                    href="{{ $bookingBaseUrl }}?{{ http_build_query([
                                                        'ruangan_id' => data_get($focusedRoom, 'id'),
                                                        'tanggal' => $carbonDate->toDateString(),
                                                        'jam_mulai' => str_replace('.', ':', (string) $slotMulai),
                                                        'jam_selesai' => str_replace('.', ':', (string) $slotSelesai),
                                                    ]) }}"
                                                    class="font-semibold text-[#14274e] hover:underline"
                                                >
                                                    Pilih &amp; Ajukan →
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-6 text-center">
                                    <p class="text-sm font-bold text-emerald-900">Seluruh Slot 06.00 – 18.00 WITA Tersedia</p>
                                    <p class="mt-1 text-xs text-emerald-800/80">
                                        Belum ada jadwal perkuliahan, praktikum, maupun peminjaman disetujui untuk ruangan ini pada tanggal terpilih.
                                    </p>
                                    @if ($focusedRoom)
                                        <div class="mt-4">
                                            <a
                                                href="{{ $bookingBaseUrl }}?{{ http_build_query([
                                                    'ruangan_id' => data_get($focusedRoom, 'id'),
                                                    'tanggal' => $carbonDate->toDateString(),
                                                    'jam_mulai' => $jamMulai,
                                                    'jam_selesai' => $jamSelesai,
                                                ]) }}"
                                                class="btn-primary text-xs"
                                            >
                                                + Ajukan Peminjaman Ruangan
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50 px-5 py-3 text-[11px] text-slate-500">
                            Ketersediaan diperiksa ulang oleh sistem saat pengajuan dikirim maupun saat Admin Prodi menyetujui (FR-11).
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
