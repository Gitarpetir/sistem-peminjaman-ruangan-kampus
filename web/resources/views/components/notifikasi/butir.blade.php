@props(['notifikasi', 'tujuan'])

<a
    href="{{ $tujuan }}"
    @if ($notifikasi->unread()) data-belum-dibaca="{{ $notifikasi->id }}" @endif
    {{ $attributes->class('-mx-3.25 block rounded-21 px-3.25 py-3.25 transition-colors duration-200 hover:bg-kabut') }}
>
    <span class="flex items-start justify-between gap-3.25">
        <b class="font-semibold">{{ $notifikasi->data['judul'] }}</b>
        @if ($notifikasi->unread())
            <span class="mt-2 size-2.5 flex-none rounded-full bg-merah"><span class="sr-only">Baru</span></span>
        @endif
    </span>
    <span class="mt-1.25 block wrap-anywhere">{{ $notifikasi->data['pesan'] }}</span>
    <span class="mt-1.25 block text-kecil text-redup">{{ $notifikasi->created_at->locale('id')->diffForHumans() }}</span>
</a>
