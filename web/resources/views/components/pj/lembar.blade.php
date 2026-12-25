@props(['item', 'aktif' => false, 'terkunci' => false])

@php
    $waktu = fn (?string $nilai) => $nilai ? Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y, H.i') : null;
    $praktikum = $item->jenis_mata_kuliah === 'praktikum';
    $terkunci = $terkunci || ! $item->semester_aktif;
    $rincian = array_filter([
        'NIM' => $item->nim,
        'Mata kuliah' => "{$item->mata_kuliah} ({$item->kode})",
        'Kelas' => $item->kelas,
        'Semester' => ucfirst($item->semester).' '.$item->tahun_akademik,
        'Mulai bertugas' => $waktu($item->mulai_pada ?? null),
        'Diajukan' => $waktu($item->diajukan_pada ?? null),
        'Diputuskan' => $waktu($item->diputuskan_pada ?? null),
        'Alasan' => $item->alasan ?? null,
    ]);
@endphp

<x-kampus.lembar :id="($aktif ? 'tugas-' : 'pengajuan-').$item->id" :judul="$item->nama" :label="$aktif ? 'PJ aktif' : 'Calon PJ'">
    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($aktif)
        @unless ($terkunci)
            <form class="grid gap-3.25" method="POST" action="{{ route('admin.pj.cabut', $item->id) }}">
                @csrf
                @method('PATCH')
                <x-kampus.uraian nama="alasan" label="Alasan pencabutan" :id="'alasan-tugas-'.$item->id" required maxlength="1000" />
                <x-kampus.tombol jenis="gelap">Cabut tugas PJ</x-kampus.tombol>
            </form>
        @endunless
    @elseif ($item->status === 'menunggu' && ! $terkunci)
        @if ($praktikum)
            <x-kampus.pesan jenis="awas">PJ praktikum mengikuti PJ kelas teori, jadi pengajuan ini tidak bisa disetujui.</x-kampus.pesan>
        @else
            <form class="grid gap-3.25" method="POST" action="{{ route('admin.pj.setujui', $item->id) }}">
                @csrf
                @method('PATCH')
                @if ($item->saingan)
                    <p class="text-redup">{{ $item->saingan }} calon lain untuk kelas ini akan ditolak otomatis.</p>
                @endif
                <x-kampus.tombol>Setujui sebagai PJ</x-kampus.tombol>
            </form>
        @endif
        <form class="grid gap-3.25 border-t border-garis pt-5.25" method="POST" action="{{ route('admin.pj.tolak', $item->id) }}">
            @csrf
            @method('PATCH')
            <x-kampus.uraian nama="alasan" label="Alasan penolakan" :id="'alasan-pengajuan-'.$item->id" required maxlength="1000" />
            <x-kampus.tombol jenis="polos">Tolak pengajuan</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
