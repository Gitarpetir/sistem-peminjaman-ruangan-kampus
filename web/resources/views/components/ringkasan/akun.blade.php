@props(['peran'])
@inject('ringkasan', 'App\Services\RingkasanService')

@php
    $jumlah = $ringkasan->akun($peran);
    $label = ['aktif' => 'Aktif', 'belum_aktivasi' => 'Belum aktivasi', 'nonaktif' => 'Nonaktif'];
    if ($peran === 'dosen') {
        $jumlah = ['aktif' => $jumlah['aktif'] + $jumlah['belum_aktivasi'], 'nonaktif' => $jumlah['nonaktif']];
        unset($label['belum_aktivasi']);
    }
    $butir = collect($label)->map(fn (string $teks, string $status) => [
        'label' => $teks, 'jumlah' => $jumlah[$status], 'url' => route("admin.{$peran}.index", ['status' => $status]),
    ]);
@endphp

<x-kampus.panel :judul="'Akun '.$peran" :angka="array_sum($jumlah)" satuan="akun terdaftar" :terbuka="$jumlah['aktif'] > 0">
    <x-kampus.batang :butir="$butir" />
</x-kampus.panel>
