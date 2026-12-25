@props(['semester' => null])
@inject('ringkasan', 'App\Services\RingkasanService')

@php
    $perHari = $ringkasan->jadwalPerHari($semester);
    $butir = collect($perHari)->map(fn (int $jumlah, int $hari) => [
        'label' => App\Services\TemplateExcelJadwal::HARI[$hari],
        'jumlah' => $jumlah,
        'url' => route('admin.jadwal.index', array_filter(['semester_id' => $semester, 'hari' => $hari])),
    ]);
@endphp

<x-kampus.panel judul="Jadwal seminggu" :angka="array_sum($perHari)" satuan="jadwal tetap">
    <x-kampus.batang :butir="$butir" />
</x-kampus.panel>
