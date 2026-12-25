@props(['tab'])

<x-kampus.segmen {{ $attributes }} label="Tampilkan" :pilihan="[
    ['label' => 'Mahasiswa', 'url' => route('admin.mahasiswa.index'), 'aktif' => $tab === 'mahasiswa'],
    ['label' => 'Dosen', 'url' => route('admin.dosen.index'), 'aktif' => $tab === 'dosen'],
]" />
