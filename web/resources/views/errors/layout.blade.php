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
        @vite(['resources/css/kampus.css'])
    @endif
</head>
<body>
    <main class="masuk">
        <div class="sisi">
            <div class="tumpuk">
                <div>
                    <p class="nama-situs">Kode @yield('code')</p>
                    <h1>@yield('heading')</h1>
                    <div class="redup keterangan-galat">@yield('message')</div>
                </div>
                <div class="aksi-tumpuk">
                    @yield('actions')
                    <a class="tombol @hasSection('actions') polos @endif" href="{{ url('/') }}">Ke halaman utama</a>
                </div>
            </div>

            <footer>
                <x-kampus.identitas-prodi>
                    <b>Program Studi Teknologi Informasi</b>Fakultas Teknik<br>Universitas Lambung Mangkurat
                </x-kampus.identitas-prodi>
            </footer>
        </div>

        <x-kampus.gerbang :terbuka="false" />
    </main>
</body>
</html>
