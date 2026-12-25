@props(['pinjam', 'sendirian' => false])
@inject('persetujuan', 'App\Services\PersetujuanPeminjamanService')

@php($halangan = $persetujuan->halangan($pinjam))

<x-pengajuan.kartu :diajukan="$pinjam->created_at" :lembar="'pinjam-'.$pinjam->id" :sendirian="$sendirian">
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$pinjam->tanggal" />
    </x-slot:kotak>

    <div>
        <h2 class="line-clamp-2 wrap-anywhere">{{ $pinjam->keperluan }}</h2>
        <p class="truncate text-redup">{{ $pinjam->pemohon->name }}</p>
    </div>
    <div>
        <b class="line-clamp-1 font-semibold">{{ $pinjam->ruangan->nama }}</b>
        <p @class(['line-clamp-2 tabular-nums', 'font-medium text-merah' => $halangan])>{{ $halangan ?? $pinjam->waktu_lengkap }}</p>
    </div>

    @unless ($halangan)
        <x-slot:setujui>
            <form method="POST" action="{{ route('admin.peminjaman.setujui', $pinjam) }}">
                @csrf
                @method('PATCH')
                <x-kampus.tombol class="w-full px-3.25">Setujui</x-kampus.tombol>
            </form>
        </x-slot:setujui>
    @endunless
</x-pengajuan.kartu>
