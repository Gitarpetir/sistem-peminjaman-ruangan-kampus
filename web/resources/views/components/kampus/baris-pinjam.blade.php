@props(['pinjam', 'terbuka' => false])

<x-kampus.baris
    :judul="Str::limit($pinjam->keperluan, 80)"
    :keterangan="$pinjam->tanggal->locale('id')->translatedFormat('l').', '.$pinjam->rentang_jam.' di '.$pinjam->ruangan->nama"
    :data-buka="'pinjam-'.$pinjam->id"
>
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$pinjam->tanggal" class="group-hover:bg-white max-md:row-span-2 max-md:w-14" />
    </x-slot:kotak>
    <x-kampus.status :nama="$pinjam->status_kini" class="max-md:col-start-2" />
</x-kampus.baris>

@push('modals')
    <x-peminjaman.lembar :pinjam="$pinjam" :terbuka="$terbuka" />
@endpush
