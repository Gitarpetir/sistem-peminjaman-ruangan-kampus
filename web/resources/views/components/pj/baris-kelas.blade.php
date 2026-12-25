@props(['kelas', 'keterangan', 'status', 'lembar'])

<x-kampus.baris :judul="$kelas->mataKuliah->nama.', '.$kelas->nama" :keterangan="$keterangan" :data-buka="$lembar" aria-haspopup="dialog">
    <x-slot:kotak>
        <x-kampus.kotak class="group-hover:bg-white">
            <b class="font-judul text-[21px] font-semibold tabular-nums">{{ $kelas->mataKuliah->sks }}</b>
            <small class="text-kecil text-redup">SKS</small>
        </x-kampus.kotak>
    </x-slot:kotak>
    <x-kampus.status class="max-md:col-start-2" :nama="$status" />
</x-kampus.baris>
