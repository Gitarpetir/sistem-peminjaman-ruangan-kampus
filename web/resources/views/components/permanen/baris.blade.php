@props(['usulan'])

<x-kampus.baris
    :judul="$usulan->jadwal->mataKuliah->nama.', '.$usulan->jadwal->kelas->nama"
    :keterangan="'Pindah ke '.$usulan->usulan->waktu_rutin"
    :data-buka="'permanen-'.$usulan->id"
    aria-haspopup="dialog"
>
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$usulan->tanggal_efektif" class="group-hover:bg-white" />
    </x-slot:kotak>
    <x-kampus.status class="max-md:col-start-2" :nama="$usulan->status" />
</x-kampus.baris>
