@props(['nama', 'alamat'])

<x-kampus.lembar id="nonaktifkan-akun" judul="Nonaktifkan akun ini?">
    <p>{{ $nama }} tidak bisa masuk sampai akunnya diaktifkan lagi. Riwayatnya tetap tersimpan.</p>
    <x-pengguna.ubah-status :alamat="$alamat">
        <x-kampus.tombol jenis="gelap">Ya, nonaktifkan</x-kampus.tombol>
        <x-kampus.tombol type="button" jenis="polos" data-tutup>Batal</x-kampus.tombol>
    </x-pengguna.ubah-status>
</x-kampus.lembar>
