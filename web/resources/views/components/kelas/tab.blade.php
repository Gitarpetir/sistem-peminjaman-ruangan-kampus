@props(['tab'])

<x-kampus.segmen {{ $attributes }} label="Tampilkan" :pilihan="[
    ['label' => 'Kelas', 'url' => route('admin.kelas.index'), 'aktif' => $tab === 'kelas'],
    ['label' => 'Semester', 'url' => route('admin.semester.index'), 'aktif' => $tab === 'semester'],
]" />
