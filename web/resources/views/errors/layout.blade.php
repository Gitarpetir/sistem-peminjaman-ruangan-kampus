@php
    $adaAset = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') @yield('badge') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>
    <link rel="icon" href="{{ asset('images/ulm.webp') }}" type="image/webp">
    @if ($adaAset)
        @fonts
        @vite(['resources/css/app.css'])
    @endif
</head>
<body>
    <x-kampus.halaman-tamu :terbuka="false">
        <div class="grid w-full max-w-105 gap-5.25">
            <div>
                <p class="mb-3.25 font-judul text-sub leading-[1.2] font-semibold text-biru max-xs:text-[16px]">Kode @yield('code')</p>
                <h1>@yield('heading')</h1>
                <div class="mt-3.25 text-redup">@yield('message')</div>
            </div>
            <div class="grid gap-2">
                @yield('actions')
                <x-kampus.tombol href="{{ url('/') }}" :jenis="$__env->hasSection('actions') ? 'polos' : 'utama'">Ke halaman utama</x-kampus.tombol>
            </div>
        </div>
    </x-kampus.halaman-tamu>
</body>
</html>
