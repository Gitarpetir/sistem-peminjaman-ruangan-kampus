@props(['usulan', 'sendirian' => false])
@inject('persetujuan', 'App\Services\PersetujuanPermanenService')

@php($halangan = Arr::first($persetujuan->periksa($usulan)['masalah']))

<x-pengajuan.kartu :diajukan="$usulan->created_at" :lembar="'permanen-'.$usulan->id" :sendirian="$sendirian">
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$usulan->tanggal_efektif" />
    </x-slot:kotak>

    <div>
        <h2 class="line-clamp-2">{{ $usulan->jadwal->mataKuliah->nama }}</h2>
        <p class="truncate text-redup">{{ $usulan->jadwal->kelas->nama }}, {{ $usulan->pengaju->name }}</p>
    </div>
    <div>
        <b class="line-clamp-2 font-semibold tabular-nums">Pindah ke {{ $usulan->usulan->waktu_rutin }}</b>
        @if ($halangan)
            <p class="line-clamp-2 font-medium text-merah">{{ $halangan }}</p>
        @endif
    </div>

    @unless ($halangan)
        <x-slot:setujui>
            <form method="POST" action="{{ route('admin.permanen.setujui', $usulan) }}">
                @csrf
                @method('PATCH')
                <x-kampus.tombol class="w-full px-3.25">Setujui</x-kampus.tombol>
            </form>
        </x-slot:setujui>
    @endunless
</x-pengajuan.kartu>
