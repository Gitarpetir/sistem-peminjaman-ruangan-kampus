@inject('menuUtama', 'App\Services\MenuService')
@php
    $pengguna = auth()->user();
    $menu = $menuUtama->untuk($pengguna);
    $peran = $menuUtama->peran($pengguna);
    $inisial = Str::of($pengguna->name)->explode(' ')->filter()->take(2)->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
    $adaKabarBaru = $pengguna->role === 'mahasiswa' && $pengguna->unreadNotifications()->exists();
    $kabar = session('success') ?? session('status') ?? session('info');
    $peringatan = session('error') ?? session('warning');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#24118f">

    <title>@yield('title', 'Beranda') — {{ config('app.name', 'Sistem Peminjaman Ruangan Kampus') }}</title>

    <link rel="icon" href="{{ asset('images/ulm.webp') }}" type="image/webp">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex min-h-svh flex-col">
    <header class="relative overflow-hidden bg-langit pb-22.25 text-white max-md:pb-13.75">
        <span class="absolute inset-0 bg-motif-terang opacity-20 mask-[linear-gradient(105deg,#0000_38%,#000)]" aria-hidden="true"></span>
        @yield('latar')

        <div class="wadah relative">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-5.25 py-5.25 max-laptop:grid-cols-[auto_1fr_auto] max-md:grid-cols-[1fr_auto] max-md:py-3.25">
                <a class="flex items-center gap-3.25 font-judul leading-[1.15] font-semibold whitespace-nowrap" href="{{ url('/') }}">
                    <img class="size-11 flex-none object-contain" src="{{ asset('images/ulm.webp') }}" width="320" height="322" alt="Universitas Lambung Mangkurat">
                    <span class="max-laptop:hidden max-md:block">Peminjaman<br>Ruangan Kampus</span>
                </a>

                <x-kampus.menu :menu="$menu" />

                <div class="flex items-center gap-1.25 justify-self-end">
                    @if ($pengguna->role === 'mahasiswa')
                        <button type="button" class="relative grid size-11 place-items-center rounded-full bg-white/9 transition-colors duration-200 hover:bg-white/20" data-buka="lembar-notifikasi" aria-label="Notifikasi{{ $adaKabarBaru ? ', ada yang baru' : '' }}">
                            <x-kampus.ikon nama="lonceng" class="size-6" />
                            @if ($adaKabarBaru)
                                <span class="absolute top-0 right-0 size-3.75 rounded-full border-2 border-[#3f22d8] bg-[#ff6a55]"></span>
                            @endif
                        </button>
                    @endif
                    <button type="button" class="flex items-center gap-3.25 rounded-full py-1.25 pr-1.25 pl-3.25 text-right transition-colors duration-200 hover:bg-white/9" data-buka="lembar-akun" aria-label="Akun {{ $pengguna->name }}">
                        <span class="font-medium max-desktop:hidden">{{ $pengguna->name }}</span>
                        <span class="grid size-11 flex-none place-items-center rounded-full bg-kuning font-semibold text-tinta">{{ $inisial }}</span>
                    </button>
                </div>
            </div>

            @hasSection('atas')
                @yield('atas')
            @else
                <div class="flex flex-wrap items-end justify-between gap-5.25 pt-atas pb-3.25">
                    <div>
                        <h1>@yield('header')</h1>
                        @hasSection('subheader')
                            <p class="mt-3.25 text-lavender">@yield('subheader')</p>
                        @endif
                    </div>
                    @hasSection('header-actions')
                        <div class="flex flex-wrap gap-2 max-md:w-full max-md:*:flex-auto">@yield('header-actions')</div>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main class="relative -mt-8.5 flex-1 rounded-t-34 bg-white bg-lembaran pt-isi pb-lapang">
        <div class="wadah">
            @if ($peringatan)
                <x-kampus.pesan jenis="buruk" role="alert">{{ $peringatan }}</x-kampus.pesan>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="relative bg-kaki py-8.5 max-md:pb-36">
        <span class="absolute inset-0 bg-motif-biru bg-bottom opacity-10 mask-[linear-gradient(#0000_10%,#000)]" aria-hidden="true"></span>
        <div class="wadah relative"><x-kampus.identitas-prodi /></div>
    </footer>

    <x-kampus.lembar id="lembar-akun" :judul="$pengguna->name" :label="$peran">
        <p class="text-redup tabular-nums">{{ $pengguna->username }}</p>
        <div class="grid gap-2">
            @if ($pengguna->role === 'mahasiswa')
                <x-kampus.tombol jenis="polos" href="{{ route('mahasiswa.kontak-admin.index') }}">Kontak admin</x-kampus.tombol>
            @elseif ($pengguna->role === 'admin')
                <x-kampus.tombol jenis="polos" href="{{ route('admin.kontak-admin.index') }}">Kontak admin</x-kampus.tombol>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-kampus.tombol jenis="polos" class="w-full">Keluar</x-kampus.tombol>
            </form>
        </div>
    </x-kampus.lembar>

    @if ($pengguna->role === 'mahasiswa')
        <x-kampus.lembar id="lembar-notifikasi" judul="Notifikasi">
            @forelse ($pengguna->notifications()->limit(10)->get() as $notifikasi)
                <div>
                    @if ($judul = $notifikasi->data['title'] ?? $notifikasi->data['judul'] ?? null)
                        <b>{{ $judul }}</b>
                    @endif
                    <p>{{ $notifikasi->data['message'] ?? $notifikasi->data['pesan'] ?? '' }}</p>
                    <p class="text-kecil text-redup">{{ $notifikasi->created_at->locale('id')->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-redup">Belum ada notifikasi.</p>
            @endforelse
        </x-kampus.lembar>
    @endif

    @if ($menu->contains('sisa', true))
        <x-kampus.lembar id="lembar-lainnya" judul="Menu lainnya">
            <div class="grid gap-2">
                @foreach ($menu->where('sisa', true) as $butir)
                    <x-kampus.tombol jenis="polos" href="{{ $butir['url'] }}">{{ $butir['label'] }}</x-kampus.tombol>
                @endforeach
            </div>
        </x-kampus.lembar>
    @endif

    <div class="absolute inset-auto m-0 max-w-[min(377px,100vw-16px)] rounded-21 border-0 bg-white p-2 text-tinta shadow-munculan open:animate-turun" data-munculan popover></div>
    <div
        class="pointer-events-none fixed bottom-8 left-1/2 z-9 max-w-[calc(100%-40px)] -translate-x-1/2 translate-y-22.5 rounded-full bg-tinta px-5.25 py-3.25 font-medium text-white opacity-0 transition duration-450 ease-lentur data-tampil:translate-y-0 data-tampil:opacity-100 max-md:bottom-26 max-md:w-max"
        data-kabar
        role="status">{{ $kabar }}</div>

    @if ($disambut = session()->pull('sambut'))
        <x-kampus.sambutan :nama="$disambut" />
    @endif

    @stack('modals')
    @stack('scripts')
</body>
</html>
