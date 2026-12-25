@php
    $orang = $pengguna->get($item->pengguna_terkait_id);
    $kelasCatatan = $kelas->get(json_decode($item->data ?? '', true)['kelas_id'] ?? null);
    $periode = $semester->get($item->semester_id);
    $waktu = Illuminate\Support\Carbon::parse($item->created_at)->locale('id');
    $tindakan = [
        'pj.diajukan' => 'mengajukan diri', 'pj.dibatalkan' => 'pengajuan dibatalkan', 'pj.disetujui' => 'disetujui sebagai PJ',
        'pj.ditolak' => 'pengajuan ditolak', 'pj.mundur' => 'berhenti sebagai PJ', 'pj.dicabut' => 'tugas PJ dicabut',
        'pj.semester_berganti' => 'tugas berakhir karena semester berganti',
    ][$item->jenis_tindakan] ?? $item->jenis_tindakan;
    $rincian = array_filter([
        'Mahasiswa' => $orang ? "{$orang->name} ({$orang->username})" : null,
        'Kelas' => $kelasCatatan ? "{$kelasCatatan->mataKuliah->nama}, {$kelasCatatan->nama}" : null,
        'Semester' => $periode ? $namaSemester($periode) : null,
        'Waktu' => $waktu->translatedFormat('l, j F Y, H.i').' WITA',
        'Pelaku' => $item->pelaku_id ? ($pengguna->get($item->pelaku_id)?->name ?? 'Tidak tersedia') : 'Sistem',
        'Status' => implode(' menjadi ', array_filter([$item->status_sebelum, $item->status_sesudah])),
        'Alasan' => $item->alasan,
    ]);
@endphp

<x-kampus.baris :judul="($orang?->name ?? 'Mahasiswa').' '.$tindakan" :keterangan="$rincian['Kelas'] ?? ''" :data-buka="'catatan-'.$item->id" aria-haspopup="dialog">
    <x-slot:kotak>
        <x-kampus.kotak class="group-hover:bg-white">
            <b class="font-judul text-[26px] leading-none font-semibold">{{ $waktu->day }}</b>
            <small class="text-kecil text-redup">{{ $waktu->translatedFormat('M') }}</small>
        </x-kampus.kotak>
    </x-slot:kotak>
    <span class="text-redup tabular-nums max-md:col-start-2">{{ $waktu->format('H.i') }}</span>
</x-kampus.baris>
<x-kampus.lembar :id="'catatan-'.$item->id" judul="Catatan PJ" label="Riwayat">
    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>
</x-kampus.lembar>
