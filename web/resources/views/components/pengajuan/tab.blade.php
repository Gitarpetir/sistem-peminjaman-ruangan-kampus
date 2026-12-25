@props(['kini'])

<x-kampus.segmen
    {{ $attributes }}
    label="Jenis pengajuan"
    :pilihan="[
        ['label' => 'Peminjaman', 'url' => route('admin.peminjaman.index'), 'aktif' => $kini === 'peminjaman'],
        ['label' => 'PJ', 'url' => route('admin.pj.pengajuan'), 'aktif' => $kini === 'pj'],
    ]"
/>
