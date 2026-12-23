<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $role = $user?->role ?? ($previewRole ?? 'mahasiswa');

    $isPjAktif = $isPj ?? (
        $role === 'mahasiswa'
        && $user
        && class_exists(\App\Services\AksesPjService::class)
        && method_exists(\App\Services\AksesPjService::class, 'punyaPenugasanAktif')
        && app(\App\Services\AksesPjService::class)->punyaPenugasanAktif()
    );

    $resolveUrl = static function (string $routeName, string $fallbackPath): string {
        return Route::has($routeName) ? route($routeName) : url($fallbackPath);
    };

    $isActiveMenu = static function (string $routePattern, string $pathPattern): bool {
        return request()->routeIs($routePattern) || request()->is($pathPattern);
    };

    $roleLabel = match ($role) {
        'admin' => 'Admin Prodi',
        'dosen' => 'Dosen',
        default => $isPjAktif ? 'Mahasiswa · PJ Aktif' : 'Mahasiswa',
    };

    $navGroups = match ($role) {
        'admin' => [
            [
                'heading' => 'Utama',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => $resolveUrl('admin.dashboard', '/admin'),
                        'active' => $isActiveMenu('admin.dashboard', 'admin'),
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Data Ruangan',
                        'href' => $resolveUrl('admin.ruangan.index', '/admin/ruangan'),
                        'active' => $isActiveMenu('admin.ruangan.*', 'admin/ruangan*'),
                        'icon' => 'building',
                    ],
                    [
                        'label' => 'Jadwal Utama',
                        'href' => $resolveUrl('admin.jadwal.index', '/admin/jadwal'),
                        'active' => $isActiveMenu('admin.jadwal.*', 'admin/jadwal*'),
                        'icon' => 'calendar',
                    ],
                ],
            ],
            [
                'heading' => 'Persetujuan',
                'items' => [
                    [
                        'label' => 'Antrean Pengajuan',
                        'href' => $resolveUrl('admin.peminjaman.index', '/admin/peminjaman'),
                        'active' => $isActiveMenu('admin.peminjaman.*', 'admin/peminjaman*'),
                        'icon' => 'clipboard',
                        'badge' => $pendingPeminjamanCount ?? null,
                    ],
                    [
                        'label' => 'Perubahan Permanen',
                        'href' => $resolveUrl('admin.perubahan-jadwal.index', '/admin/perubahan-jadwal'),
                        'active' => $isActiveMenu('admin.perubahan-jadwal.*', 'admin/perubahan-jadwal*'),
                        'icon' => 'arrows',
                        'badge' => $pendingPerubahanCount ?? null,
                    ],
                ],
            ],
            [
                'heading' => 'Akun & Pemantauan',
                'items' => [
                    [
                        'label' => 'Akun & Aktivasi',
                        'href' => route('admin.mahasiswa.index'),
                        'active' => request()->routeIs('admin.mahasiswa.*', 'admin.dosen.*'),
                        'icon' => 'users',
                    ],
                    [
                        'label' => 'Semester & Kelas',
                        'href' => $resolveUrl('admin.semester.index', '/admin/semester'),
                        'active' => request()->routeIs('admin.semester.*', 'admin.kelas.*') || request()->is('admin/semester*', 'admin/kelas*'),
                        'icon' => 'academic',
                    ],
                    [
                        'label' => 'Penugasan PJ',
                        'href' => route('admin.pj.pengajuan'),
                        'active' => $isActiveMenu('admin.pj.*', 'admin/pj*'),
                        'icon' => 'badge',
                    ],
                    [
                        'label' => 'Kontak Admin',
                        'href' => route('admin.kontak-admin.index'),
                        'active' => $isActiveMenu('admin.kontak-admin.*', 'admin/kontak-admin*'),
                        'icon' => 'chat',
                    ],
                    [
                        'label' => 'Pemantauan & Riwayat',
                        'href' => $resolveUrl('admin.riwayat.index', '/admin/riwayat'),
                        'active' => $isActiveMenu('admin.riwayat.*', 'admin/riwayat*'),
                        'icon' => 'clock',
                    ],
                ],
            ],
        ],
        'dosen' => [
            [
                'heading' => 'Jadwal Ruangan',
                'items' => [
                    [
                        'label' => 'Kalender Jadwal',
                        'href' => $resolveUrl('dosen.jadwal.index', '/dosen/jadwal'),
                        'active' => $isActiveMenu('dosen.jadwal.*', 'dosen/jadwal*'),
                        'icon' => 'calendar',
                    ],
                ],
            ],
        ],
        default => [
            [
                'heading' => 'Menu Utama',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => $resolveUrl('mahasiswa.dashboard', '/mahasiswa'),
                        'active' => $isActiveMenu('mahasiswa.dashboard', 'mahasiswa'),
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Daftar Ruangan',
                        'href' => $resolveUrl('mahasiswa.ruangan.index', '/mahasiswa/ruangan'),
                        'active' => $isActiveMenu('mahasiswa.ruangan.*', 'mahasiswa/ruangan*'),
                        'icon' => 'building',
                    ],
                    [
                        'label' => 'Jadwal & Kalender',
                        'href' => $resolveUrl('mahasiswa.jadwal.index', '/mahasiswa/jadwal'),
                        'active' => $isActiveMenu('mahasiswa.jadwal.*', 'mahasiswa/jadwal*'),
                        'icon' => 'calendar',
                    ],
                    [
                        'label' => 'Cek Ketersediaan',
                        'href' => $resolveUrl('mahasiswa.ketersediaan.index', '/mahasiswa/ketersediaan'),
                        'active' => $isActiveMenu('mahasiswa.ketersediaan.*', 'mahasiswa/ketersediaan*'),
                        'icon' => 'search',
                    ],
                ],
            ],
            [
                'heading' => 'Peminjaman',
                'items' => [
                    [
                        'label' => 'Peminjaman Ruangan',
                        'href' => $resolveUrl('mahasiswa.peminjaman.index', '/mahasiswa/peminjaman'),
                        'active' => $isActiveMenu('mahasiswa.peminjaman.*', 'mahasiswa/peminjaman*'),
                        'icon' => 'clipboard',
                    ],
                    [
                        'label' => 'Riwayat & Status',
                        'href' => $resolveUrl('mahasiswa.riwayat.index', '/mahasiswa/riwayat'),
                        'active' => $isActiveMenu('mahasiswa.riwayat.*', 'mahasiswa/riwayat*'),
                        'icon' => 'clock',
                    ],
                ],
            ],
            [
                'heading' => 'Penanggung Jawab (PJ)',
                'items' => array_values(array_filter([
                    $isPjAktif ? [
                        'label' => 'Mata Kuliah Saya',
                        'href' => $resolveUrl('mahasiswa.pj.mata-kuliah.index', '/mahasiswa/mata-kuliah-saya'),
                        'active' => $isActiveMenu('mahasiswa.pj.mata-kuliah.*', 'mahasiswa/mata-kuliah-saya*'),
                        'icon' => 'academic',
                        'badge' => 'PJ',
                    ] : null,
                    [
                        'label' => 'Pengajuan PJ',
                        'href' => $resolveUrl('mahasiswa.pj.pengajuan.index', '/mahasiswa/pengajuan-pj'),
                        'active' => $isActiveMenu('mahasiswa.pj.pengajuan.*', 'mahasiswa/pengajuan-pj*'),
                        'icon' => 'badge',
                    ],
                    [
                        'label' => 'Kontak Admin',
                        'href' => route('mahasiswa.kontak-admin.index'),
                        'active' => $isActiveMenu('mahasiswa.kontak-admin.*', 'mahasiswa/kontak-admin*'),
                        'icon' => 'chat',
                    ],
                ])),
            ],
        ],
    };

    $historyUrl = match ($role) {
        'admin' => $resolveUrl('admin.riwayat.index', '/admin/riwayat'),
        'dosen' => $resolveUrl('dosen.jadwal.index', '/dosen/jadwal'),
        default => $resolveUrl('mahasiswa.riwayat.index', '/mahasiswa/riwayat'),
    };

    $logoutUrl = $resolveUrl('logout', '/logout');
    $notificationsUrl = Route::has('notifikasi.index')
        ? route('notifikasi.index')
        : (Route::has('notifications.index') ? route('notifications.index') : $historyUrl);
    $markAllReadUrl = Route::has('notifikasi.read-all')
        ? route('notifikasi.read-all')
        : (Route::has('notifications.read-all') ? route('notifications.read-all') : null);
    $userDisplayName = $user?->name ?? 'Pengguna';
    $userIdentifier = $user?->username ?? '';
    $userInitials = collect(explode(' ', trim($userDisplayName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';

    $todayLabel = now('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y');
@endphp

<body class="min-h-screen bg-[#f3f5f9] text-slate-800">
    {{-- Backdrop sidebar mobile --}}
    <div
        data-sidebar-backdrop
        class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-[1px] lg:hidden"
        aria-hidden="true"
    ></div>

    <div class="flex min-h-screen">
        {{-- Sidebar Navigasi Deep Navy FT ULM (Gambar 8, 9, 11) --}}
        <aside
            data-sidebar
            aria-label="Navigasi utama"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-[#14274e] text-white shadow-xl transition-transform duration-200 ease-out lg:static lg:translate-x-0 lg:shadow-none"
        >
            {{-- Header Brand FT ULM --}}
            <div class="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-4">
                <a href="{{ $navGroups[0]['items'][0]['href'] ?? url('/') }}" class="flex items-center gap-3">
                    <x-brand-emblem size="sm" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold tracking-wide text-white">FT ULM</p>
                        <p class="text-[11px] text-blue-200/80">Sistem Peminjaman Ruangan</p>
                    </div>
                </a>

                <button
                    type="button"
                    data-sidebar-close
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-blue-200 hover:bg-white/10 hover:text-white lg:hidden"
                    aria-label="Tutup menu navigasi"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Daftar Menu per Peran --}}
            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-semibold tracking-wider text-blue-200/60 uppercase">
                            {{ $group['heading'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        class="group flex items-center justify-between gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-[#275dad] text-white shadow-xs' : 'text-blue-100/85 hover:bg-white/10 hover:text-white' }}"
                                    >
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="shrink-0 {{ $item['active'] ? 'text-white' : 'text-blue-200/75 group-hover:text-white' }}" aria-hidden="true">
                                                @switch($item['icon'])
                                                    @case('home')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                                                        @break
                                                    @case('calendar')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                                        @break
                                                    @case('building')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>
                                                        @break
                                                    @case('search')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                                        @break
                                                    @case('clipboard')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" /></svg>
                                                        @break
                                                    @case('clock')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                                        @break
                                                    @case('academic')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" /></svg>
                                                        @break
                                                    @case('badge')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" /></svg>
                                                        @break
                                                    @case('users')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                                        @break
                                                    @case('arrows')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
                                                        @break
                                                    @case('chat')
                                                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
                                                        @break
                                                @endswitch
                                            </span>
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </span>

                                        @if (! empty($item['badge']))
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ is_numeric($item['badge']) ? 'bg-rose-500 text-white' : 'bg-amber-400 text-[#14274e]' }}">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach

                @if ($role === 'dosen')
                    <div class="rounded-lg border border-white/15 bg-white/5 p-3 text-xs leading-relaxed text-blue-100/85">
                        <p class="font-semibold text-white">Akses Hanya Baca</p>
                        <p class="mt-1">Akun dosen digunakan untuk memantau jadwal ruangan dan perubahan pertemuan.</p>
                    </div>
                @endif
            </nav>

            {{-- Profil Pengguna & Tombol Keluar di Bawah Sidebar (Gambar 8, 9, 11) --}}
            <div class="border-t border-white/10 bg-[#0f1f3f] p-3.5">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#275dad] text-xs font-bold text-white ring-2 ring-white/15">
                        {{ $userInitials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ $userDisplayName }}</p>
                        <p class="truncate text-[11px] text-blue-200/80">{{ $roleLabel }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ $logoutUrl }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-blue-100 transition hover:bg-rose-600 hover:border-rose-500 hover:text-white"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar Putih Bersih (Gambar 8, 9, 11) --}}
            <header class="sticky top-0 z-30 flex min-h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-2.5 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        data-sidebar-open
                        aria-expanded="false"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-[#14274e] lg:hidden"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold text-[#14274e] sm:text-lg">
                            @yield('header', 'Dashboard')
                        </h1>
                        <p class="truncate text-xs text-slate-500">
                            @hasSection('subheader')
                                @yield('subheader')
                            @else
                                {{ $todayLabel }} · WITA
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    @yield('header-actions')

                    @if ($role !== 'dosen')
                        <x-notification-bell
                            :notifications="$notifications ?? []"
                            :unread-count="$unreadCount ?? null"
                            :notifications-url="$notificationsUrl"
                            :history-url="$historyUrl"
                            :mark-all-read-url="$markAllReadUrl"
                        />
                    @endif

                    {{-- Dropdown Akun Cepat --}}
                    <div class="relative" data-dropdown-root>
                        <button
                            type="button"
                            data-dropdown-toggle="user-menu-dropdown"
                            aria-expanded="false"
                            aria-haspopup="true"
                            aria-label="Menu akun pengguna"
                            class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 p-1 pr-2.5 text-left transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#275dad] focus:ring-offset-1"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#14274e] text-xs font-bold text-white">
                                {{ $userInitials }}
                            </span>
                            <span class="hidden max-w-28 truncate text-xs font-semibold text-slate-700 sm:block">
                                {{ $userDisplayName }}
                            </span>
                        </button>

                        <div
                            id="user-menu-dropdown"
                            data-dropdown-menu
                            class="absolute right-0 z-50 mt-2 hidden w-60 origin-top-right overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
                        >
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $userDisplayName }}</p>
                                @if ($userIdentifier)
                                    <p class="truncate text-xs text-slate-500">{{ $userIdentifier }}</p>
                                @endif
                                <span class="mt-1.5 inline-flex rounded-md bg-[#eef4fc] px-2 py-0.5 text-[11px] font-semibold text-[#14274e]">
                                    {{ $roleLabel }}
                                </span>
                            </div>

                            <div class="p-1.5">
                                <form method="POST" action="{{ $logoutUrl }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                        </svg>
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Konten Halaman --}}
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-5 space-y-3 empty:hidden">
                        @if (session('success'))
                            <x-alert type="success">{{ session('success') }}</x-alert>
                        @endif
                        @if (session('status'))
                            <x-alert type="success">{{ session('status') }}</x-alert>
                        @endif
                        @if (session('error'))
                            <x-alert type="error">{{ session('error') }}</x-alert>
                        @endif
                        @if (session('warning'))
                            <x-alert type="warning">{{ session('warning') }}</x-alert>
                        @endif
                        @if (session('info'))
                            <x-alert type="info">{{ session('info') }}</x-alert>
                        @endif
                    </div>

                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </main>

            <footer class="border-t border-slate-200/80 bg-white px-4 py-3 text-xs text-slate-500 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-1 sm:flex-row">
                    <span>Sistem Informasi Peminjaman Ruangan · S1 Teknologi Informasi FT ULM</span>
                    <span>Zona Waktu: WITA (UTC+8)</span>
                </div>
            </footer>
        </div>
    </div>

    @stack('modals')
    @stack('scripts')
</body>
</html>
