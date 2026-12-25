@props(['pesan', 'admin' => false])

<x-kampus.baris
    :judul="$admin ? $pesan->pelapor->name.', '.Str::lcfirst($pesan->nama_topik) : $pesan->nama_topik"
    :keterangan="Str::limit($pesan->pesan, 90)"
    :data-buka="'pesan-'.$pesan->id"
    class="wrap-anywhere"
    aria-haspopup="dialog"
>
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$pesan->created_at" class="group-hover:bg-white" />
    </x-slot:kotak>
    <x-kampus.status class="max-md:col-start-2" :nama="$pesan->nama_status" />
</x-kampus.baris>
