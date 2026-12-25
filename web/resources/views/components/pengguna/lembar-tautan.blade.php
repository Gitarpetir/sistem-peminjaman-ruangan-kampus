@props(['belumAktivasi', 'angkatan' => null])

<x-kampus.lembar id="tautan-angkatan" judul="Tautan per angkatan" label="Aktivasi akun">
    @if ($belumAktivasi)
        <form class="grid gap-5.25" method="POST" action="{{ route('admin.mahasiswa.aktivasi.angkatan') }}" data-unduh="Tautan diterbitkan. Buka berkas Excel yang terunduh.">
            @csrf
            <div class="grid gap-2">
                <span class="font-semibold">Angkatan</span>
                <x-kampus.pemilih label="Angkatan" nama="angkatan" :kini="$angkatan" :pilihan="collect($belumAktivasi)->map(fn ($jumlah, $tahun) => [
                    'nilai' => $tahun, 'teks' => (string) $tahun, 'keterangan' => $jumlah.' belum aktivasi',
                ])->values()->all()" />
            </div>
            <p class="text-redup">Setiap mahasiswa mendapat satu tautan untuk membuat kata sandi. Semuanya ada di berkas Excel yang terunduh, berlaku 24 jam, dan hanya untuk satu kali pakai.</p>
            <x-kampus.pesan jenis="awas">Tautan lama angkatan ini tidak bisa dipakai lagi. Kirim setiap tautan secara pribadi.</x-kampus.pesan>
            <x-kampus.tombol>Terbitkan tautan</x-kampus.tombol>
        </form>
    @else
        <p class="text-redup">Semua mahasiswa dengan akun aktif sudah membuat kata sandi.</p>
    @endif
</x-kampus.lembar>
