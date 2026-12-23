@php
    $code = trim($__env->yieldContent('code', '500'));
    $badge = trim($__env->yieldContent('badge', 'Terjadi Kesalahan'));
    $heading = trim($__env->yieldContent('heading', 'Terjadi kendala saat memuat halaman'));
    $tone = trim($__env->yieldContent('tone', 'navy'));
    $skipAuthLookup = trim($__env->yieldContent('skip_auth_lookup', '0')) === '1';

    $badgeClasses = match ($tone) {
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'sky' => 'bg-sky-50 text-sky-800 ring-sky-200',
        default => 'bg-blue-50 text-[#14274e] ring-blue-200',
    };

    $accentClasses = match ($tone) {
        'rose' => 'from-rose-600 to-rose-700',
        'amber' => 'from-amber-500 to-amber-600',
        'sky' => 'from-[#1e3a6e] to-[#275dad]',
        default => 'from-[#14274e] to-[#275dad]',
    };

    $homeUrl = '/';
    $homeLabel = 'Kembali ke Beranda';

    if (! $skipAuthLookup) {
        try {
            $user = auth()->check() ? auth()->user() : null;
            $role = $user?->peran;

            if ($role === 'admin' && \Illuminate\Support\Facades\Route::has('admin.dashboard')) {
                $homeUrl = route('admin.dashboard');
                $homeLabel = 'Kembali ke Dashboard Admin';
            } elseif ($role === 'dosen' && \Illuminate\Support\Facades\Route::has('dosen.jadwal.index')) {
                $homeUrl = route('dosen.jadwal.index');
                $homeLabel = 'Kembali ke Jadwal Dosen';
            } elseif ($role === 'mahasiswa' && \Illuminate\Support\Facades\Route::has('mahasiswa.jadwal.index')) {
                $homeUrl = route('mahasiswa.jadwal.index');
                $homeLabel = 'Kembali ke Dashboard';
            } elseif (\Illuminate\Support\Facades\Route::has('login')) {
                $homeUrl = route('login');
                $homeLabel = 'Ke Halaman Login';
            }
        } catch (\Throwable) {
            $homeUrl = '/';
            $homeLabel = 'Kembali ke Beranda';
        }
    }

    $hasViteAssets = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $badge }} — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    @if ($hasViteAssets)
        @vite(['resources/css/app.css'])
    @else
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #0e1d3a 0%, #14274e 50%, #1e3a6e 100%);
                color: #1e293b;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px 16px;
            }
            .error-fallback-card {
                width: 100%;
                max-width: 512px;
                background: #ffffff;
                border-radius: 16px;
                padding: 32px 28px;
                box-shadow: 0 24px 48px rgba(14, 29, 58, 0.35);
                text-align: center;
            }
        </style>
    @endif
</head>
<body class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-gradient-to-br from-[#0e1d3a] via-[#14274e] to-[#1e3a6e] px-4 py-8 text-slate-800 sm:px-6">
    {{-- Ornamen latar konsisten dengan tema FT ULM --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-28 -left-24 h-80 w-80 rounded-full bg-[#275dad]/25 blur-3xl"></div>
        <div class="absolute -right-24 -bottom-28 h-96 w-96 rounded-full bg-sky-400/15 blur-3xl"></div>
        <svg class="absolute top-12 right-8 hidden h-28 w-28 text-white/10 sm:block lg:right-20" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="15" y1="85" x2="85" y2="15" />
            <line x1="35" y1="85" x2="85" y2="35" />
            <line x1="55" y1="85" x2="85" y2="55" />
            <line x1="15" y1="65" x2="65" y2="15" />
        </svg>
    </div>

    <main class="relative z-10 w-full max-w-lg">
        <section class="error-fallback-card overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/20">
            <div class="h-1.5 w-full bg-gradient-to-r {{ $accentClasses }}"></div>

            <div class="px-6 py-8 text-center sm:px-8 sm:py-10">
                {{-- Header identitas prodi --}}
                <div class="mb-5 flex flex-col items-center gap-2">
                    <x-brand-emblem size="md" />
                    <p class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        S1 Teknologi Informasi · FT ULM
                    </p>
                </div>

                {{-- Badge dan kode status --}}
                <div class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $badgeClasses }}">
                    <span>Kesalahan {{ $code }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $badge }}</span>
                </div>

                <p class="mt-3 text-5xl font-extrabold tracking-tight text-[#14274e] sm:text-6xl">
                    {{ $code }}
                </p>

                <h1 class="mt-3 text-lg font-bold text-slate-900 sm:text-xl">
                    {{ $heading }}
                </h1>

                <div class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    @yield('message')
                </div>

                {{-- Tombol aksi --}}
                <div class="mt-7 flex flex-col items-stretch justify-center gap-2.5 sm:flex-row sm:items-center">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a
                            href="{{ $homeUrl }}"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#14274e] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e3a6e] focus:outline-none focus:ring-2 focus:ring-[#275dad] focus:ring-offset-2"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 12 2-2m0 0 7-7 7 7M5 10v10a1 1 0 0 0 1 1h3m10-11 2 2m-2-2v10a1 1 0 0 1-1 1h-3m-6 0a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1m-6 0h6" />
                            </svg>
                            <span>{{ $homeLabel }}</span>
                        </a>

                        <button
                            type="button"
                            onclick="window.history.length > 1 ? window.history.back() : window.location.assign('{{ $homeUrl }}')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                            </svg>
                            <span>Halaman Sebelumnya</span>
                        </button>
                    @endif
                </div>
            </div>
        </section>

        <footer class="mt-6 text-center text-xs text-blue-100/75">
            <p>Sistem Peminjaman Ruangan Kampus · Fakultas Teknik ULM Banjarmasin</p>
            <p class="mt-1 text-[11px] text-blue-200/60">Jam Operasional: Sen–Jum 06.00–18.00 · Sab 06.00–18.00 (Khusus Lab) · Min Tutup (WITA)</p>
        </footer>
    </main>
</body>
</html>
