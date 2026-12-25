@props(['akun'])

<x-kampus.lembar :id="'akun-'.$akun['id']" :judul="$akun['nama']" :label="Str::ucfirst(str_replace('_', ' ', $akun['status']))">
    <dl class="grid gap-3.25 wrap-anywhere">
        <x-kampus.butir-data label="NIM">{{ $akun['nim'] }}</x-kampus.butir-data>
        <x-kampus.butir-data label="Email">{{ $akun['email'] ?? 'Belum diisi' }}</x-kampus.butir-data>
        <x-kampus.butir-data label="Angkatan">{{ $akun['angkatan'] ?? 'Belum diisi' }}</x-kampus.butir-data>
        @if ($akun['kelas_pj'])
            <x-kampus.butir-data label="PJ untuk kelas">
                @foreach ($akun['kelas_pj'] as $kelas)
                    <span class="block">{{ $kelas }}</span>
                @endforeach
            </x-kampus.butir-data>
        @endif
        @if ($akun['profil'])
            <x-kampus.butir-data label="Profil">{{ $akun['profil'] }}</x-kampus.butir-data>
        @endif
    </dl>

    @if ($akun['is_active'])
        <form class="grid gap-3.25" method="POST" action="{{ route('admin.mahasiswa.aktivasi.individual', $akun['id']) }}" data-unduh="Tautan diterbitkan. Buka berkas Excel yang terunduh.">
            @csrf
            @if ($akun['sudah_aktivasi'])
                <p class="text-redup">Mahasiswa ini lupa kata sandi? Kirim tautan baru kepadanya. Tautannya ada di berkas Excel yang terunduh dan berlaku 24 jam. Kata sandi lama tetap berlaku sampai ia menyimpan yang baru.</p>
                <x-kampus.tombol jenis="polos">Buat tautan baru</x-kampus.tombol>
            @else
                <p class="text-redup">Mahasiswa ini belum membuat kata sandi. Tautannya ada di berkas Excel yang terunduh, berlaku 24 jam, dan hanya untuk satu kali pakai. Tautan lama tidak bisa dipakai lagi.</p>
                <x-kampus.tombol>Terbitkan tautan</x-kampus.tombol>
            @endif
        </form>
    @else
        <x-pengguna.ubah-status :alamat="route('admin.mahasiswa.status', $akun['id'])" aktifkan>
            <p class="mb-2 text-redup">Akun nonaktif tidak bisa masuk.</p>
            <x-kampus.tombol>Aktifkan akun</x-kampus.tombol>
        </x-pengguna.ubah-status>
    @endif
    <x-kampus.tombol jenis="polos" :href="route('admin.mahasiswa.edit', $akun['id'])">Ubah akun</x-kampus.tombol>
</x-kampus.lembar>
