@props(['pinjam', 'href' => null])

@php($jam = fn ($waktu) => str_replace(':', '.', substr($waktu, 0, 5)))

<x-kampus.baris
    :href="$href"
    :judul="$pinjam->keperluan"
    :keterangan="$pinjam->ruangan->nama.', '.$jam($pinjam->jam_mulai).'–'.$jam($pinjam->jam_selesai)"
>
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$pinjam->tanggal" class="group-hover:bg-white max-md:row-span-2 max-md:w-14" />
    </x-slot:kotak>
    <x-kampus.status :nama="$pinjam->status" class="max-md:col-start-2" />
</x-kampus.baris>
