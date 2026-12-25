@props(['kini'])
@inject('kontak', 'App\Services\KontakAdminService')

@php
    $pesanBaru = $kontak->jumlahBaru();
    $labelPesan = $pesanBaru ? "Pesan ({$pesanBaru})" : 'Pesan';
@endphp

<x-kampus.segmen
    {{ $attributes }}
    label="Jenis pengajuan"
    :pilihan="[
        ['label' => 'Peminjaman', 'url' => route('admin.peminjaman.index'), 'aktif' => $kini === 'peminjaman'],
        ['label' => 'Jadwal', 'url' => route('admin.permanen.index'), 'aktif' => $kini === 'permanen'],
        ['label' => 'PJ', 'url' => route('admin.pj.pengajuan'), 'aktif' => $kini === 'pj'],
        ['label' => $labelPesan, 'url' => route('admin.kontak-admin.index'), 'aktif' => $kini === 'pesan'],
    ]"
/>
