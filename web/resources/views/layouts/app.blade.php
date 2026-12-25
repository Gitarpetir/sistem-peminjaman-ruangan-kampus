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
    @hasSection('tampilan_baru')
        @vite(['resources/css/kampus.css', 'resources/js/kampus.js'])
    @else
        @vite(['resources/css/app.css', 'resources/css/kampus.css', 'resources/js/app.js', 'resources/js/kampus.js'])
    @endif
    @stack('styles')
</head>
<body class="halaman">
    <header class="atas">
        @yield('latar')
        <div class="wadah">
            <div class="kepala-situs">
                <a class="merek" href="{{ url('/') }}">
                    <img src="{{ asset('images/ulm.webp') }}" width="320" height="322" alt="Universitas Lambung Mangkurat">
                    <span>Peminjaman<br>Ruangan Kampus</span>
                </a>

                <x-kampus.menu :menu="$menu" />

                <div class="kanan-kepala">
                    @if ($pengguna->role === 'mahasiswa')
                        <button type="button" @class(['lonceng', 'baru' => $adaKabarBaru]) data-buka="lembar-notifikasi" aria-label="Notifikasi{{ $adaKabarBaru ? ', ada yang baru' : '' }}">
                            <x-kampus.ikon nama="lonceng" />
                        </button>
                    @endif
                    <button type="button" class="akun" data-buka="lembar-akun" aria-label="Akun {{ $pengguna->name }}">
                        <span>{{ $pengguna->name }}</span>
                        <span class="inisial">{{ $inisial }}</span>
                    </button>
                </div>
            </div>

            @hasSection('atas')
                @yield('atas')
            @else
                <div class="judul-halaman">
                    <div>
                        <h1>@yield('header')</h1>
                        @hasSection('subheader')
                            <p>@yield('subheader')</p>
                        @endif
                    </div>
                    @hasSection('header-actions')
                        <div class="aksi-judul">@yield('header-actions')</div>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main class="lembaran">
        <div class="wadah">
            @if ($peringatan)
                <p class="pesan buruk" role="alert">{{ $peringatan }}</p>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="kaki">
        <div class="wadah">
            <x-kampus.identitas-prodi>
                <b>Program Studi Teknologi Informasi</b>Fakultas Teknik, <span class="utuh">Universitas Lambung Mangkurat</span>
            </x-kampus.identitas-prodi>
        </div>
    </footer>

    <x-kampus.lembar id="lembar-akun" :judul="$pengguna->name" :label="$peran">
        <p class="redup angka">{{ $pengguna->username }}</p>
        <div class="aksi">
            @if ($pengguna->role === 'mahasiswa')
                <a class="tombol polos" href="{{ route('mahasiswa.kontak-admin.index') }}">Kontak admin</a>
            @elseif ($pengguna->role === 'admin')
                <a class="tombol polos" href="{{ route('admin.kontak-admin.index') }}">Kontak admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="tombol polos">Keluar</button>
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
                    <p class="redup kecil">{{ $notifikasi->created_at->locale('id')->diffForHumans() }}</p>
                </div>
            @empty
                <p class="redup">Belum ada notifikasi.</p>
            @endforelse
        </x-kampus.lembar>
    @endif

    @if ($menu->contains('sisa', true))
        <x-kampus.lembar id="lembar-lainnya" judul="Menu lainnya">
            <div class="aksi">
                @foreach ($menu->where('sisa', true) as $butir)
                    <a class="tombol polos" href="{{ $butir['url'] }}">{{ $butir['label'] }}</a>
                @endforeach
            </div>
        </x-kampus.lembar>
    @endif

    <div class="munculan" data-munculan popover></div>
    <div class="kabar" data-kabar role="status">{{ $kabar }}</div>

    @if ($disambut = session()->pull('sambut'))
        <x-kampus.sambutan :nama="$disambut" />
    @endif

    @stack('modals')
    @stack('scripts')
</body>
</html>
