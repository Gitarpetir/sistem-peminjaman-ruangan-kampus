@props(['pinjam', 'terbuka' => false])
@inject('persetujuan', 'App\Services\PersetujuanPeminjamanService')

@php
    $id = 'pinjam-'.$pinjam->id;
    $menunggu = $pinjam->status === 'menunggu';
    $dipesan = $pinjam->status_kini === 'disetujui';
    $halangan = $persetujuan->halangan($pinjam);
    $pesaing = $persetujuan->pesaing($pinjam);
    $waktu = fn ($nilai) => $nilai?->locale('id')->translatedFormat('j F Y, H.i');
    $oleh = fn ($pelaku, $nilai) => $pelaku ? "{$pelaku->name}, {$waktu($nilai)}" : null;
    $surat = $pinjam->verifikasiSurat;
    $rincian = array_filter([
        'Pemohon' => "{$pinjam->pemohon->name}, {$pinjam->pemohon->username}",
        'Waktu' => $pinjam->tanggal->locale('id')->translatedFormat('l, j F Y').', '.$pinjam->rentang_jam.' WITA',
        'Ruangan' => $pinjam->ruangan->nama,
        'Diajukan' => $waktu($pinjam->created_at),
        'Diputuskan oleh' => $oleh($pinjam->pemutus, $pinjam->diputuskan_pada),
        'Dibatalkan oleh' => $oleh($pinjam->pembatal, $pinjam->dibatalkan_pada),
        'Alasan' => $pinjam->alasan_keputusan,
        'Surat Ketua Program Studi' => match (true) {
            $pinjam->bersurat => 'Sudah diperiksa '.$oleh($surat->pemeriksa, $surat->diperiksa_pada),
            $pinjam->status_kini === 'disetujui' => 'Tidak ada',
            default => null,
        },
    ]);
@endphp

<x-kampus.lembar :id="$id" :judul="$pinjam->keperluan" class="[&_h2]:wrap-anywhere" :data-terbuka="$terbuka">
    <x-kampus.status :nama="$pinjam->status_kini" />

    <dl class="grid gap-3.25">
        @foreach ($rincian as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>

    @if ($halangan)
        <x-kampus.pesan jenis="buruk">{{ $halangan }} Pengajuan ini tidak bisa disetujui.</x-kampus.pesan>
    @elseif ($pesaing->isNotEmpty())
        <x-kampus.pesan jenis="awas">{{ $pesaing->map(fn ($lain) => "{$lain->pemohon->name} ({$lain->rentang_jam})")->implode(', ') }} juga mengajukan ruangan ini.</x-kampus.pesan>
    @endif

    @if ($menunggu)
        @unless ($halangan)
            <form class="grid gap-3.25" method="POST" action="{{ route('admin.peminjaman.setujui', $pinjam) }}">
                @csrf
                @method('PATCH')
                <x-kampus.centang name="bersurat" value="1">Surat Ketua Program Studi sudah kuperiksa</x-kampus.centang>
                <x-kampus.tombol>Setujui</x-kampus.tombol>
            </form>
        @endunless
        <form @class(['grid gap-3.25', 'border-t border-garis pt-5.25' => ! $halangan]) method="POST" action="{{ route('admin.peminjaman.tolak', $pinjam) }}">
            @csrf
            @method('PATCH')
            <x-kampus.uraian nama="alasan" label="Alasan penolakan" :id="'alasan-tolak-'.$pinjam->id" required maxlength="1000" />
            <x-kampus.taut-isi :tujuan="'alasan-tolak-'.$pinjam->id" isi="Untuk kegiatan ini, silakan ajukan surat peminjaman ruangan yang ditandatangani Ketua Program Studi. Hubungi Admin Prodi untuk proses selanjutnya.">Minta surat resmi</x-kampus.taut-isi>
            <x-kampus.tombol jenis="polos">Tolak pengajuan</x-kampus.tombol>
        </form>
    @elseif ($dipesan)
        <form class="grid" method="POST" action="{{ route('admin.peminjaman.surat', $pinjam) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="bersurat" value="{{ $pinjam->bersurat ? 0 : 1 }}">
            <x-kampus.tombol :jenis="$pinjam->bersurat ? 'polos' : 'utama'">{{ $pinjam->bersurat ? 'Cabut tanda surat' : 'Tandai surat sudah diperiksa' }}</x-kampus.tombol>
            <small class="mt-2 text-kecil text-redup">Peminjaman bersurat tidak bisa diambil alih PJ.</small>
        </form>
        <form class="grid gap-3.25 border-t border-garis pt-5.25" method="POST" action="{{ route('admin.peminjaman.batalkan', $pinjam) }}">
            @csrf
            @method('PATCH')
            <x-kampus.uraian nama="alasan" label="Alasan pembatalan" :id="'alasan-batal-'.$pinjam->id" required maxlength="1000" />
            <x-kampus.tombol jenis="gelap">Batalkan peminjaman</x-kampus.tombol>
        </form>
    @endif
</x-kampus.lembar>
