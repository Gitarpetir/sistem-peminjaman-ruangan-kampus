<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#24118f">

    <title>@yield('title', 'Masuk') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    <link rel="icon" href="{{ asset('images/ulm.webp') }}" type="image/webp">
    @fonts
    @vite(['resources/css/kampus.css', 'resources/js/kampus.js'])
</head>
<body>
    <main class="masuk">
        <div class="sisi">
            @yield('content')

            <footer>
                <x-kampus.identitas-prodi>
                    <b>Program Studi Teknologi Informasi</b>Fakultas Teknik<br>Universitas Lambung Mangkurat
                </x-kampus.identitas-prodi>
            </footer>
        </div>

        <x-kampus.gerbang />
    </main>

    <div class="cahaya" data-cahaya role="status"></div>
    <template id="tanda-berhasil">
        <span class="tanda"><x-kampus.ikon nama="centang" /></span>
        <span class="sr-only">Berhasil masuk. Membuka halaman utama.</span>
    </template>
</body>
</html>
