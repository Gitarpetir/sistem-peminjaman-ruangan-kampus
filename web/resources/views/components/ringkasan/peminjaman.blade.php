@inject('ringkasan', 'App\Services\RingkasanService')

@if ($pinjam = $ringkasan->peminjamanTerdekat(auth()->user()))
    <aside class="sticky top-5.25 max-lg:static">
        <x-kampus.kartu-emas>
            <div class="flex flex-wrap justify-between gap-x-3.25 font-semibold">
                <span>Peminjaman terdekat</span>
                <span>{{ ucfirst($pinjam->status_kini) }}</span>
            </div>
            <p class="font-judul text-judul leading-none font-semibold tabular-nums">{{ $pinjam->tanggal->locale('id')->translatedFormat('j M') }}</p>
            <div>
                <h2>{{ $pinjam->ruangan->nama }}</h2>
                <p class="tabular-nums">{{ $pinjam->tanggal->locale('id')->translatedFormat('l') }}, {{ $pinjam->rentang_jam }}</p>
            </div>
            <x-kampus.tombol jenis="gelap" class="justify-self-start" :href="route('mahasiswa.peminjaman.index', ['buka' => $pinjam->id])">Lihat rincian</x-kampus.tombol>
        </x-kampus.kartu-emas>
    </aside>
@else
    <x-kampus.panel judul="Butuh ruangan?" satuan="Pilih waktunya, lalu lihat ruangan yang kosong." pintu>
        <x-kampus.tombol jenis="kuning" class="justify-self-start" :href="route('mahasiswa.ketersediaan.index')">Cari ruangan kosong</x-kampus.tombol>
    </x-kampus.panel>
@endif
