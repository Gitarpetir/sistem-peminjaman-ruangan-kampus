<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-gradient-to-br from-[#0e1d3a] via-[#14274e] to-[#1e3a6e] px-4 py-8 text-slate-800 sm:px-6">
    {{-- Ornamen geometris halus sesuai rancangan halaman login (Gambar 8) --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-28 -left-24 h-80 w-80 rounded-full bg-[#275dad]/25 blur-3xl"></div>
        <div class="absolute -right-24 -bottom-28 h-96 w-96 rounded-full bg-sky-400/15 blur-3xl"></div>

        {{-- Garis diagonal dekoratif kanan atas --}}
        <svg class="absolute top-12 right-8 hidden h-28 w-28 text-white/10 sm:block lg:right-20" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="15" y1="85" x2="85" y2="15" />
            <line x1="35" y1="85" x2="85" y2="35" />
            <line x1="55" y1="85" x2="85" y2="55" />
            <line x1="15" y1="65" x2="65" y2="15" />
        </svg>

        {{-- Aksen bintang kecil & titik dekoratif --}}
        <svg class="absolute top-1/3 right-12 hidden h-6 w-6 text-sky-200/35 md:block lg:right-28" viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 2 14.4 9.6 22 12 14.4 14.4 12 22 9.6 14.4 2 12 9.6 9.6Z" />
        </svg>
        <div class="absolute bottom-14 left-12 hidden items-center gap-2 md:flex lg:left-24">
            <span class="h-2 w-2 rounded-full bg-white/30"></span>
            <span class="h-2 w-2 rounded-full bg-white/20"></span>
            <span class="h-2 w-2 rounded-full bg-white/15"></span>
        </div>
    </div>

    <main class="relative z-10 w-full max-w-md">
        {{-- Flash message --}}
        <div class="mb-4 space-y-2.5 empty:hidden">
            @if (session('status'))
                <x-alert type="success">{{ session('status') }}</x-alert>
            @endif
            @if (session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif
            @if (session('error'))
                <x-alert type="error">{{ session('error') }}</x-alert>
            @endif
            @if (session('warning'))
                <x-alert type="warning">{{ session('warning') }}</x-alert>
            @endif
        </div>

        @yield('content')

        <footer class="mt-6 text-center text-xs text-blue-100/75">
            <p>Program Studi S1 Teknologi Informasi · Fakultas Teknik ULM Banjarmasin</p>
            <p class="mt-1 text-[11px] text-blue-200/60">Jam Operasional: Sen–Jum 06.00–18.00 · Sab 06.00–18.00 (Khusus Lab) · Min Tutup (WITA)</p>
        </footer>
    </main>

    @stack('scripts')
</body>
</html>
