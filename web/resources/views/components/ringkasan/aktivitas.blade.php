@inject('riwayat', 'App\Services\RiwayatService')

@php
    $perHari = $riwayat->tujuhHari(auth()->user());
    $butir = collect($perHari)->map(fn (int $jumlah, string $tanggal) => [
        'label' => today()->isSameDay($tanggal) ? 'Hari ini' : Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j M'),
        'jumlah' => $jumlah,
        'url' => url()->current().'?tanggal='.$tanggal,
    ]);
@endphp

<x-kampus.panel judul="7 hari terakhir" :angka="array_sum($perHari)" satuan="catatan">
    <x-kampus.batang :butir="$butir" />
</x-kampus.panel>
