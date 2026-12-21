@props([
    'actionUrl' => '#',
    'bookingUrl' => null,
    'ruangans' => [],
    'mataKuliahs' => [],
    'events' => [],
    'viewMode' => 'harian',
    'selectedDate' => null,
    'readOnly' => false,
    'showMyCoursesFilter' => false,
])

@php
    use Illuminate\Support\Carbon;

    $ruanganList = collect($ruangans);
    $mataKuliahList = collect($mataKuliahs);
    $eventList = collect($events);

    $mode = in_array(request('view', $viewMode), ['harian', 'mingguan', 'bulanan'], true)
        ? request('view', $viewMode)
        : 'harian';

    $dateString = request('tanggal', $selectedDate ?: now('Asia/Makassar')->toDateString());
    try {
        $carbonDate = Carbon::parse($dateString, 'Asia/Makassar')->locale('id');
    } catch (\Throwable) {
        $carbonDate = now('Asia/Makassar')->locale('id');
    }

    $filterRuangan = request('ruangan_id', '');
    $filterMatkul = request('mata_kuliah_id', '');
    $filterJenis = request('jenis', '');
    $filterMyCourses = $showMyCoursesFilter && (bool) request('mata_kuliah_saya', false);

    $prevDate = match ($mode) {
        'mingguan' => $carbonDate->copy()->subWeek()->toDateString(),
        'bulanan' => $carbonDate->copy()->subMonth()->startOfMonth()->toDateString(),
        default => $carbonDate->copy()->subDay()->toDateString(),
    };

    $nextDate = match ($mode) {
        'mingguan' => $carbonDate->copy()->addWeek()->toDateString(),
        'bulanan' => $carbonDate->copy()->addMonth()->startOfMonth()->toDateString(),
        default => $carbonDate->copy()->addDay()->toDateString(),
    };

    $todayDate = now('Asia/Makassar')->toDateString();

    $buildQuery = static function (array $overrides = []) use ($actionUrl, $mode, $carbonDate, $filterRuangan, $filterMatkul, $filterJenis, $filterMyCourses): string {
        $params = array_filter(array_merge([
            'view' => $mode,
            'tanggal' => $carbonDate->toDateString(),
            'ruangan_id' => $filterRuangan,
            'mata_kuliah_id' => $filterMatkul,
            'jenis' => $filterJenis,
            'mata_kuliah_saya' => $filterMyCourses ? '1' : null,
        ], $overrides), static fn ($value) => $value !== null && $value !== '');

        return $actionUrl . (count($params) ? '?' . http_build_query($params) : '');
    };

    $eventVisual = static function (string $jenis): array {
        return match ($jenis) {
            'praktikum' => [
                'card' => 'border-l-4 border-l-purple-600 border-purple-200 bg-purple-50 text-purple-950 hover:bg-purple-100/80',
                'pill' => 'bg-purple-100 text-purple-800',
                'label' => 'Praktikum',
            ],
            'perubahan_sementara' => [
                'card' => 'border-l-4 border-l-orange-500 border-orange-200 bg-orange-50 text-orange-950 hover:bg-orange-100/80',
                'pill' => 'bg-orange-100 text-orange-800',
                'label' => 'Perubahan Sementara',
            ],
            'peminjaman' => [
                'card' => 'border-l-4 border-l-amber-500 border-amber-200 bg-amber-50 text-amber-950 hover:bg-amber-100/80',
                'pill' => 'bg-amber-100 text-amber-900',
                'label' => 'Peminjaman Disetujui',
            ],
            default => [
                'card' => 'border-l-4 border-l-blue-600 border-blue-200 bg-blue-50 text-blue-950 hover:bg-blue-100/80',
                'pill' => 'bg-blue-100 text-blue-800',
                'label' => 'Kuliah',
            ],
        };
    };

    $serializeEvent = static function ($event) use ($eventVisual): string {
        $jenis = (string) data_get($event, 'jenis', 'kuliah');
        $isBooking = $jenis === 'peminjaman';
        $canViewBorrower = (bool) data_get($event, 'can_view_borrower', false);

        $payload = [
            'jenis' => $jenis,
            'jenis_label' => $eventVisual($jenis)['label'],
            'judul' => $isBooking
                ? 'Peminjaman Ruangan'
                : (string) data_get($event, 'mata_kuliah', data_get($event, 'judul', 'Kegiatan')),
            'kelas' => $isBooking ? null : data_get($event, 'kelas'),
            'pj' => $isBooking ? null : (data_get($event, 'pj') ?: 'Belum ada PJ'),
            'ruangan' => (string) data_get($event, 'ruangan', '-'),
            'tanggal' => (string) data_get($event, 'tanggal_label', data_get($event, 'tanggal', '-')),
            'jam' => trim((string) data_get($event, 'jam_mulai', '') . '–' . (string) data_get($event, 'jam_selesai', '') . ' WITA'),
            'keterangan_perubahan' => $isBooking ? null : data_get($event, 'keterangan_perubahan'),
            'can_view_borrower' => $isBooking && $canViewBorrower,
            'peminjam' => ($isBooking && $canViewBorrower) ? data_get($event, 'peminjam') : null,
            'keperluan' => ($isBooking && $canViewBorrower) ? data_get($event, 'keperluan') : null,
        ];

        return e(json_encode($payload, JSON_UNESCAPED_UNICODE));
    };

    $isMinggu = $carbonDate->isSunday();
    $isSabtu = $carbonDate->isSaturday();

    $visibleRooms = $filterRuangan !== ''
        ? $ruanganList->filter(fn ($r) => (string) data_get($r, 'id') === (string) $filterRuangan)->values()
        : $ruanganList;

    $hours = range(6, 17);

    $weekStart = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);
    $weekDays = collect(range(0, 5))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));

    $monthStart = $carbonDate->copy()->startOfMonth();
    $monthGridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
    $monthGridEnd = $carbonDate->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
    $monthDays = collect();
    for ($cursor = $monthGridStart->copy(); $cursor->lte($monthGridEnd); $cursor->addDay()) {
        $monthDays->push($cursor->copy());
    }

    $periodHeading = match ($mode) {
        'mingguan' => $weekStart->translatedFormat('d M') . ' – ' . $weekStart->copy()->addDays(5)->translatedFormat('d M Y'),
        'bulanan' => $carbonDate->translatedFormat('F Y'),
        default => $carbonDate->translatedFormat('l, d F Y'),
    };
@endphp

<div class="space-y-5">
    {{-- Panel Filter Jadwal (FR-03) --}}
    <section class="card p-5" aria-label="Filter kalender jadwal">
        <form method="GET" action="{{ $actionUrl }}" class="space-y-4">
            <input type="hidden" name="view" value="{{ $mode }}">

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-2">
                    <label for="cal-tanggal" class="form-label">Tanggal</label>
                    <input id="cal-tanggal" name="tanggal" type="date" value="{{ $carbonDate->toDateString() }}" class="form-input">
                </div>

                <div class="lg:col-span-3">
                    <label for="cal-ruangan" class="form-label">Ruangan</label>
                    <select id="cal-ruangan" name="ruangan_id" class="form-input">
                        <option value="">Seluruh Ruangan (8)</option>
                        @foreach ($ruanganList as $room)
                            <option value="{{ data_get($room, 'id') }}" @selected((string) $filterRuangan === (string) data_get($room, 'id'))>
                                {{ data_get($room, 'nama') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="cal-matkul" class="form-label">Mata Kuliah</label>
                    <select id="cal-matkul" name="mata_kuliah_id" class="form-input">
                        <option value="">Semua Mata Kuliah</option>
                        @foreach ($mataKuliahList as $mk)
                            <option value="{{ data_get($mk, 'id') }}" @selected((string) $filterMatkul === (string) data_get($mk, 'id'))>
                                {{ data_get($mk, 'kode') ? data_get($mk, 'kode') . ' — ' : '' }}{{ data_get($mk, 'nama') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="cal-jenis" class="form-label">Jenis Kegiatan</label>
                    <select id="cal-jenis" name="jenis" class="form-input">
                        <option value="">Semua Jenis</option>
                        <option value="kuliah" @selected($filterJenis === 'kuliah')>Kuliah</option>
                        <option value="praktikum" @selected($filterJenis === 'praktikum')>Praktikum</option>
                        <option value="perubahan_sementara" @selected($filterJenis === 'perubahan_sementara')>Perubahan Sementara</option>
                        <option value="peminjaman" @selected($filterJenis === 'peminjaman')>Peminjaman Disetujui</option>
                    </select>
                </div>

                <div class="flex items-end gap-2 lg:col-span-2">
                    <button type="submit" class="btn-primary w-full">Terapkan</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5">
                <div class="flex flex-wrap items-center gap-3">
                    @if ($showMyCoursesFilter)
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $filterMyCourses ? 'border-[#275dad] bg-[#eef4fc] text-[#14274e]' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                            <input
                                type="checkbox"
                                name="mata_kuliah_saya"
                                value="1"
                                @checked($filterMyCourses)
                                onchange="this.form.submit()"
                                class="h-3.5 w-3.5 rounded border-slate-300 text-[#14274e] focus:ring-[#275dad]"
                            >
                            <span>Mata Kuliah Saya (PJ)</span>
                        </label>
                    @endif

                    @if ($readOnly)
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                            Mode Hanya Baca (Dosen)
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($filterRuangan !== '' || $filterMatkul !== '' || $filterJenis !== '' || $filterMyCourses)
                        <a href="{{ $buildQuery(['ruangan_id' => null, 'mata_kuliah_id' => null, 'jenis' => null, 'mata_kuliah_saya' => null]) }}" class="text-xs font-semibold text-rose-600 hover:underline">
                            Reset Filter
                        </a>
                    @endif

                    @if (! $readOnly && $bookingUrl)
                        <a href="{{ $bookingUrl }}" class="btn-primary px-3.5 py-2 text-xs">
                            + Ajukan Peminjaman Ruangan
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    {{-- Toolbar Kalender: Navigasi Tanggal + Switcher Harian/Mingguan/Bulanan --}}
    <section class="card overflow-hidden">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2">
                <a href="{{ $buildQuery(['tanggal' => $prevDate]) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 hover:text-[#14274e]" aria-label="Periode sebelumnya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </a>
                <a href="{{ $buildQuery(['tanggal' => $todayDate]) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    Hari Ini
                </a>
                <a href="{{ $buildQuery(['tanggal' => $nextDate]) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 hover:text-[#14274e]" aria-label="Periode berikutnya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </a>
                <h2 class="ml-1 text-sm font-bold text-[#14274e] sm:text-base">
                    {{ $periodHeading }}
                </h2>
            </div>

            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1" role="tablist" aria-label="Mode tampilan kalender">
                @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $key => $label)
                    <a
                        href="{{ $buildQuery(['view' => $key]) }}"
                        role="tab"
                        aria-selected="{{ $mode === $key ? 'true' : 'false' }}"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $mode === $key ? 'bg-[#14274e] text-white shadow-xs' : 'text-slate-600 hover:text-[#14274e]' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Legenda Warna + Label Teks Wajib (FR-03) --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/80 px-5 py-2.5 text-xs">
            <span class="mr-1 font-semibold text-slate-500">Keterangan:</span>
            <x-status-badge status="kuliah" size="xs" />
            <x-status-badge status="praktikum" size="xs" />
            <x-status-badge status="perubahan_sementara" size="xs" />
            <x-status-badge status="peminjaman" size="xs" />
            <x-status-badge status="kosong" size="xs" />
            <x-status-badge status="diblokir" size="xs" />
        </div>

        {{-- MODE HARIAN (Default FR-03: hari ini untuk seluruh ruangan, 06.00–18.00 WITA) --}}
        @if ($mode === 'harian')
            @if ($isMinggu)
                <div class="p-8 text-center">
                    <div class="mx-auto inline-flex items-center gap-2 rounded-lg bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">
                        Diblokir · Hari Minggu
                    </div>
                    <h3 class="mt-3 text-base font-bold text-[#14274e]">Seluruh Ruangan Tutup</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Sesuai jam operasional Prodi S1 Teknologi Informasi, seluruh ruang kelas dan laboratorium tutup pada hari Minggu.
                    </p>
                </div>
            @else
                @if ($isSabtu)
                    <div class="border-b border-slate-200 bg-slate-100 px-5 py-3 text-xs text-slate-700">
                        <strong class="text-slate-900">Info Hari Sabtu:</strong> Ruang kelas A12–A16 diblokir otomatis dengan keterangan <em>“Ruangan digunakan untuk perkuliahan mahasiswa magister.”</em> Hanya ketiga laboratorium yang beroperasi pukul 06.00–18.00 WITA.
                    </div>
                @endif

                <div class="divide-y divide-slate-100 p-4 sm:p-5">
                    @forelse ($visibleRooms as $room)
                        @php
                            $roomId = data_get($room, 'id');
                            $roomName = data_get($room, 'nama');
                            $roomJenis = data_get($room, 'jenis', 'kelas');
                            $roomAktif = (bool) data_get($room, 'is_aktif', true);
                            $isBlockedSaturday = $isSabtu && $roomJenis === 'kelas';

                            $roomEvents = $eventList->filter(function ($ev) use ($roomId, $roomName, $carbonDate) {
                                $matchRoom = (string) data_get($ev, 'ruangan_id') === (string) $roomId
                                    || strcasecmp((string) data_get($ev, 'ruangan'), (string) $roomName) === 0;
                                $evDate = data_get($ev, 'tanggal');
                                $matchDate = ! $evDate || $evDate === $carbonDate->toDateString();
                                return $matchRoom && $matchDate;
                            })->sortBy('jam_mulai')->values();
                        @endphp

                        <div class="py-4 first:pt-1 last:pb-1">
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-[#14274e]">{{ $roomName }}</h3>
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        {{ $roomJenis === 'laboratorium' ? 'Laboratorium' : 'Ruang Kelas' }} · {{ data_get($room, 'kapasitas', 0) }} orang
                                    </span>
                                    @if (! $roomAktif)
                                        <x-status-badge status="nonaktif" size="xs" />
                                    @endif
                                </div>
                                <span class="text-[11px] font-medium text-slate-500">06.00 – 18.00 WITA</span>
                            </div>

                            @if (! $roomAktif)
                                <div class="rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-xs font-medium text-slate-600">
                                    Diblokir — Ruangan sedang nonaktif.
                                </div>
                            @elseif ($isBlockedSaturday)
                                <div class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-xs font-medium text-slate-700">
                                    Diblokir (Sabtu) — Ruangan digunakan untuk perkuliahan mahasiswa magister.
                                </div>
                            @elseif ($roomEvents->isEmpty())
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                                    <span class="font-medium">Kosong / Tersedia sepanjang 06.00 – 18.00 WITA</span>
                                    @if (! $readOnly && $bookingUrl)
                                        <a href="{{ $bookingUrl }}?ruangan_id={{ urlencode((string) $roomId) }}&tanggal={{ urlencode($carbonDate->toDateString()) }}" class="font-semibold text-[#14274e] hover:underline">
                                            Ajukan Peminjaman →
                                        </a>
                                    @endif
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($roomEvents as $ev)
                                        @php
                                            $jenis = (string) data_get($ev, 'jenis', 'kuliah');
                                            $visual = $eventVisual($jenis);
                                            $isBooking = $jenis === 'peminjaman';
                                            $title = $isBooking
                                                ? 'Peminjaman Ruangan'
                                                : (string) data_get($ev, 'mata_kuliah', data_get($ev, 'judul', 'Kegiatan'));
                                            $sub = $isBooking
                                                ? ((bool) data_get($ev, 'can_view_borrower', false) ? data_get($ev, 'keperluan') : 'Klik untuk detail waktu')
                                                : trim(implode(' · ', array_filter([
                                                    data_get($ev, 'kelas'),
                                                    data_get($ev, 'pj') ? 'PJ: ' . data_get($ev, 'pj') : null,
                                                ])));
                                        @endphp
                                        <button
                                            type="button"
                                            data-event-trigger
                                            data-event-detail="{{ $serializeEvent($ev) }}"
                                            class="flex flex-col rounded-lg border p-3 text-left transition {{ $visual['card'] }}"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-bold">
                                                    {{ data_get($ev, 'jam_mulai') }} – {{ data_get($ev, 'jam_selesai') }} WITA
                                                </span>
                                                <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $visual['pill'] }}">
                                                    {{ $visual['label'] }}
                                                </span>
                                            </div>
                                            <p class="mt-1.5 truncate text-sm font-bold">{{ $title }}</p>
                                            @if ($sub)
                                                <p class="mt-0.5 truncate text-xs opacity-80">{{ $sub }}</p>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-slate-500">
                            Belum ada data ruangan yang dimuat untuk kalender ini.
                        </div>
                    @endforelse
                </div>
            @endif

        {{-- MODE MINGGUAN (Senin – Sabtu) --}}
        @elseif ($mode === 'mingguan')
            <div class="grid grid-cols-1 divide-y divide-slate-200 md:grid-cols-2 lg:grid-cols-6 lg:divide-x lg:divide-y-0">
                @foreach ($weekDays as $day)
                    @php
                        $dayStr = $day->toDateString();
                        $dayEvents = $eventList->filter(fn ($ev) => data_get($ev, 'tanggal') === $dayStr)->sortBy('jam_mulai')->values();
                        $isToday = $dayStr === $todayDate;
                    @endphp
                    <div class="flex flex-col p-3.5 {{ $isToday ? 'bg-blue-50/35' : '' }}">
                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2">
                            <div>
                                <p class="text-xs font-bold uppercase {{ $isToday ? 'text-[#275dad]' : 'text-slate-500' }}">
                                    {{ $day->translatedFormat('D') }}
                                </p>
                                <p class="text-sm font-extrabold text-[#14274e]">
                                    {{ $day->translatedFormat('d M') }}
                                </p>
                            </div>
                            <a href="{{ $buildQuery(['view' => 'harian', 'tanggal' => $dayStr]) }}" class="text-[11px] font-semibold text-[#275dad] hover:underline">
                                Harian
                            </a>
                        </div>

                        @if ($day->isSaturday())
                            <div class="mb-2 rounded bg-slate-100 px-2 py-1 text-[10px] font-medium text-slate-600">
                                A12–A16: Magister · Lab buka 06.00–18.00
                            </div>
                        @endif

                        <div class="space-y-2">
                            @forelse ($dayEvents as $ev)
                                @php
                                    $jenis = (string) data_get($ev, 'jenis', 'kuliah');
                                    $visual = $eventVisual($jenis);
                                    $title = $jenis === 'peminjaman'
                                        ? 'Peminjaman Ruangan'
                                        : (string) data_get($ev, 'mata_kuliah', data_get($ev, 'judul', 'Kegiatan'));
                                @endphp
                                <button
                                    type="button"
                                    data-event-trigger
                                    data-event-detail="{{ $serializeEvent($ev) }}"
                                    class="w-full rounded-lg border p-2.5 text-left transition {{ $visual['card'] }}"
                                >
                                    <p class="text-[11px] font-bold">{{ data_get($ev, 'jam_mulai') }}–{{ data_get($ev, 'jam_selesai') }}</p>
                                    <p class="mt-0.5 truncate text-xs font-bold">{{ $title }}</p>
                                    <p class="truncate text-[11px] opacity-80">{{ data_get($ev, 'ruangan') }} · {{ $visual['label'] }}</p>
                                </button>
                            @empty
                                <p class="rounded-lg border border-dashed border-emerald-200 bg-emerald-50/40 px-2.5 py-3 text-center text-[11px] font-medium text-emerald-800">
                                    Kosong
                                </p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

        {{-- MODE BULANAN --}}
        @else
            <div class="overflow-x-auto">
                <div class="min-w-[680px]">
                    <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-bold text-slate-600">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                            <div class="py-2.5">{{ $dayName }}</div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-7 divide-x divide-y divide-slate-100">
                        @foreach ($monthDays as $day)
                            @php
                                $dayStr = $day->toDateString();
                                $inMonth = $day->month === $carbonDate->month;
                                $isToday = $dayStr === $todayDate;
                                $dayEvents = $eventList->filter(fn ($ev) => data_get($ev, 'tanggal') === $dayStr)->sortBy('jam_mulai')->values();
                            @endphp
                            <div class="min-h-28 p-2 {{ ! $inMonth ? 'bg-slate-50/80 text-slate-400' : 'bg-white' }} {{ $day->isSunday() ? 'bg-slate-100/70' : '' }}">
                                <div class="flex items-center justify-between">
                                    <a
                                        href="{{ $buildQuery(['view' => 'harian', 'tanggal' => $dayStr]) }}"
                                        class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $isToday ? 'bg-[#14274e] text-white' : 'hover:bg-slate-100' }}"
                                    >
                                        {{ $day->day }}
                                    </a>
                                    @if ($day->isSunday())
                                        <span class="text-[10px] font-semibold text-slate-500">Tutup</span>
                                    @elseif ($day->isSaturday() && $inMonth)
                                        <span class="text-[10px] font-medium text-slate-500">Lab</span>
                                    @endif
                                </div>

                                <div class="mt-1.5 space-y-1">
                                    @foreach ($dayEvents->take(3) as $ev)
                                        @php
                                            $jenis = (string) data_get($ev, 'jenis', 'kuliah');
                                            $visual = $eventVisual($jenis);
                                            $title = $jenis === 'peminjaman'
                                                ? 'Peminjaman'
                                                : (string) data_get($ev, 'mata_kuliah', data_get($ev, 'judul', 'Kegiatan'));
                                        @endphp
                                        <button
                                            type="button"
                                            data-event-trigger
                                            data-event-detail="{{ $serializeEvent($ev) }}"
                                            class="block w-full truncate rounded px-1.5 py-0.5 text-left text-[10px] font-semibold transition {{ $visual['pill'] }} hover:opacity-85"
                                        >
                                            {{ data_get($ev, 'jam_mulai') }} {{ $title }} ({{ data_get($ev, 'ruangan') }})
                                        </button>
                                    @endforeach

                                    @if ($dayEvents->count() > 3)
                                        <a href="{{ $buildQuery(['view' => 'harian', 'tanggal' => $dayStr]) }}" class="block text-[10px] font-semibold text-[#275dad] hover:underline">
                                            +{{ $dayEvents->count() - 3 }} kegiatan lagi
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </section>
</div>

{{-- Modal Detail Pertemuan / Peminjaman (FR-03 + Privasi Peminjaman Umum) --}}
@pushOnce('modals')
    <div
        id="schedule-event-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="event-modal-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <div>
                    <span id="event-modal-badge" class="inline-flex rounded-md bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-800">
                        Kegiatan
                    </span>
                    <h3 id="event-modal-title" class="mt-1.5 text-base font-bold text-[#14274e]">
                        Detail Jadwal
                    </h3>
                </div>
                <button type="button" data-modal-close class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup detail">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <dl class="space-y-3 px-6 py-5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Ruangan</dt>
                    <dd id="event-modal-ruangan" class="text-right font-semibold text-slate-900">-</dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Tanggal</dt>
                    <dd id="event-modal-tanggal" class="text-right font-semibold text-slate-900">-</dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Waktu</dt>
                    <dd id="event-modal-jam" class="text-right font-semibold text-slate-900">-</dd>
                </div>

                <div id="event-modal-row-kelas" class="hidden justify-between gap-4 border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Kelas / Paralel</dt>
                    <dd id="event-modal-kelas" class="text-right font-semibold text-slate-900">-</dd>
                </div>
                <div id="event-modal-row-pj" class="hidden justify-between gap-4 border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">PJ Mata Kuliah</dt>
                    <dd id="event-modal-pj" class="text-right font-semibold text-slate-900">-</dd>
                </div>
                <div id="event-modal-row-perubahan" class="hidden border-t border-slate-100 pt-3">
                    <dt class="text-xs font-semibold text-orange-700">Keterangan Perubahan</dt>
                    <dd id="event-modal-perubahan" class="mt-1 rounded-lg bg-orange-50 px-3 py-2 text-xs text-orange-900">-</dd>
                </div>

                <div id="event-modal-row-peminjam" class="hidden justify-between gap-4 border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Pemohon</dt>
                    <dd id="event-modal-peminjam" class="text-right font-semibold text-slate-900">-</dd>
                </div>
                <div id="event-modal-row-keperluan" class="hidden border-t border-slate-100 pt-3">
                    <dt class="text-slate-500">Keperluan</dt>
                    <dd id="event-modal-keperluan" class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700">-</dd>
                </div>
                <div id="event-modal-privacy-note" class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    Identitas peminjam dan keperluan disembunyikan pada kalender bersama demi privasi pemohon (FR-03).
                </div>
            </dl>

            <div class="flex justify-end border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" data-modal-close class="btn-secondary">Tutup</button>
            </div>
        </div>
    </div>
@endPushOnce
