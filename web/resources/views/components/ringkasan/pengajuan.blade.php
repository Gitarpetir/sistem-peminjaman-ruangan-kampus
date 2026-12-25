@inject('ringkasan', 'App\Services\RingkasanService')

@php
    $menunggu = $ringkasan->pengajuan();
    $total = array_sum($menunggu);
@endphp

<x-kampus.panel :judul="$total ? 'Menunggu keputusanmu' : 'Semua sudah diproses'" :angka="$total" satuan="pengajuan" :terbuka="$total > 0">
    <x-kampus.batang :butir="[
        ['label' => 'Peminjaman', 'jumlah' => $menunggu['peminjaman'], 'url' => route('admin.peminjaman.index', ['status' => 'menunggu'])],
        ['label' => 'Perubahan jadwal', 'jumlah' => $menunggu['permanen'], 'url' => route('admin.permanen.index', ['status' => 'menunggu'])],
        ['label' => 'Calon PJ', 'jumlah' => $menunggu['pj'], 'url' => route('admin.pj.pengajuan', ['status' => 'menunggu'])],
    ]" />
</x-kampus.panel>
