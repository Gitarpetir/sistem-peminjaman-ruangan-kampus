@props(['notifikasi', 'tujuan'])

<x-kampus.baris
    :judul="$notifikasi->data['judul']"
    :keterangan="$notifikasi->data['pesan']"
    :href="$tujuan"
    :data-belum-dibaca="$notifikasi->unread() ? $notifikasi->id : null"
    class="wrap-anywhere"
>
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$notifikasi->created_at" class="group-hover:bg-white" />
    </x-slot:kotak>
    <span class="flex items-center gap-2 whitespace-nowrap text-redup max-md:col-start-2">
        @if ($notifikasi->unread())
            <span class="size-2.5 rounded-full bg-merah"><span class="sr-only">Baru</span></span>
        @endif
        {{ $notifikasi->created_at->locale('id')->diffForHumans() }}
    </span>
</x-kampus.baris>
