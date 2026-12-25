@props(['kini'])

<x-kampus.segmen
    {{ $attributes }}
    label="Jenis pengajuan"
    :pilihan="[
        ['label' => 'Peminjaman', 'url' => route('admin.peminjaman.index'), 'aktif' => $kini === 'peminjaman'],
        ['label' => 'Jadwal', 'url' => route('admin.permanen.index'), 'aktif' => $kini === 'permanen'],
        ['label' => 'PJ', 'url' => route('admin.pj.pengajuan'), 'aktif' => $kini === 'pj'],
    ]"
/>
