@props(['item', 'sendirian' => false])

<x-pengajuan.kartu :diajukan="$item->diajukan_pada" :lembar="'pengajuan-'.$item->id" :sendirian="$sendirian">
    <x-slot:kotak>
        <x-kampus.kotak-inisial :nama="$item->nama" />
    </x-slot:kotak>

    <div>
        <h2 class="line-clamp-2">{{ $item->nama }}</h2>
        <p class="text-redup tabular-nums">{{ $item->nim }}</p>
    </div>
    <div>
        <b class="line-clamp-2 font-semibold">Calon PJ {{ $item->mata_kuliah }}, {{ $item->kelas }}</b>
        @if ($item->saingan)
            <p class="text-redup">{{ $item->saingan }} calon lain untuk kelas ini</p>
        @endif
    </div>

    @if ($item->jenis_mata_kuliah === 'teori')
        <x-slot:setujui>
            <form method="POST" action="{{ route('admin.pj.setujui', $item->id) }}">
                @csrf
                @method('PATCH')
                <x-kampus.tombol class="w-full px-3.25">Setujui</x-kampus.tombol>
            </form>
        </x-slot:setujui>
    @endif
</x-pengajuan.kartu>
