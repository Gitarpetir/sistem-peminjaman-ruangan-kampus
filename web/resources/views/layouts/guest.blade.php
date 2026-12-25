<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#24118f">

    <title>@yield('title', 'Masuk') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    <link rel="icon" href="{{ asset('images/ulm.webp') }}" type="image/webp">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <x-kampus.halaman-tamu>
        @yield('content')
    </x-kampus.halaman-tamu>

    <div class="fixed inset-0 z-20 hidden place-content-center bg-mentari data-buka:grid data-buka:animate-masuki" data-cahaya role="status"></div>
    <template id="tanda-berhasil">
        <x-kampus.tanda class="tanda animate-[naik_.5s_.5s_var(--ease-lentur)_both]" />
        <span class="sr-only">Berhasil masuk. Membuka halaman utama.</span>
    </template>
</body>
</html>
