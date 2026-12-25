@props(['usulan', 'admin' => false, 'terbuka' => false])
@inject('persetujuan', 'App\Services\PersetujuanPermanenService')

@php
    $jadwal = $usulan->jadwal;
    $menunggu = $usulan->status === 'menunggu';
    $hasil = $admin && $menunggu ? $persetujuan->periksa($usulan) : null;
    $halangan = $hasil ? Arr::first($hasil['masalah']) : null;
    $waktu = fn ($nilai) => $nilai?->locale('id')->translatedFormat('j F Y, H.i');
    $rincian = array_filter([
        'Diajukan oleh' => $admin ? "{$usulan->pengaju->name}, {$usulan->pengaju->username}" : null,
        'Kelas' => "{$jadwal->kelas->nama}, {$jadwal->jenis_kegiatan}",
        'Jadwal lama' => $jadwal->waktu_rutin,
        'Jadwal baru' => $usulan->usulan->waktu_rutin,
        'Mulai berlaku' => $usulan->tanggal_efektif->locale('id')->translatedFormat('l, j F Y'),
        'Pertemuan yang berubah' => $hasil && $hasil['tanggal'] ? count($hasil['tanggal']).' pertemuan' : null,
        'Alasan' => $usulan->alasan,
        'Diputuskan' => $usulan->diputuskan_pada ? implode(', ', array_filter([$admin ? $usulan->pemutus?->name : null, $waktu($usulan->diputuskan_pada)])) : null,
        $usulan->status === 'ditolak' ? 'Alasan penolakan' : 'Keterangan' => $usulan->alasan_keputusan,
    ]);
@endphp

<x-kampus.lembar :id="'permanen-'.$usulan->id" :judul="$jadwal->mataKuliah->nama" label="Perubahan jadwal tetap" :data-terbuka="$terbuka">
    <x-kampus.status :nama="$usulan->status" />

    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($halangan && $hasil['bentrok']->isNotEmpty())
        <x-jadwal.daftar-bentrok :bentrok="$hasil['bentrok']" />
    @elseif ($halangan)
        <x-kampus.pesan jenis="buruk">{{ $halangan }}</x-kampus.pesan>
    @endif

    @if ($menunggu && $admin)
        @unless ($halangan)
            <form class="grid" method="POST" action="{{ route('admin.permanen.setujui', $usulan) }}">
                @csrf
                @method('PATCH')
                <x-kampus.tombol>Setujui</x-kampus.tombol>
            </form>
        @endunless
        <form @class(['grid gap-3.25', 'border-t border-garis pt-5.25' => ! $halangan]) method="POST" action="{{ route('admin.permanen.tolak', $usulan) }}">
            @csrf
            @method('PATCH')
            <x-kampus.uraian nama="alasan" label="Alasan penolakan" :id="'alasan-permanen-'.$usulan->id" required maxlength="1000" />
            <x-kampus.tombol jenis="polos">Tolak usulan</x-kampus.tombol>
        </form>
    @elseif ($menunggu)
        <p class="text-redup">Jadwal lama tetap berlaku sampai Admin Prodi menyetujui.</p>
        <form class="grid" method="POST" action="{{ route('mahasiswa.pj.permanen.batalkan', $usulan) }}">
            @csrf
            @method('PATCH')
            <x-kampus.tombol jenis="polos">Batalkan usulan</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
