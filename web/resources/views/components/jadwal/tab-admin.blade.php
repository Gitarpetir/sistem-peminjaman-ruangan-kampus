@props(['tab'])

<x-kampus.segmen {{ $attributes }} label="Tampilan jadwal" :pilihan="[
    ['label' => 'Kalender', 'url' => route('admin.jadwal.kalender'), 'aktif' => $tab === 'kalender'],
    ['label' => 'Jadwal tetap', 'url' => route('admin.jadwal.index'), 'aktif' => $tab === 'tetap'],
]" />
