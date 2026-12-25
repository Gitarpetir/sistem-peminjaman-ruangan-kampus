@props(['item', 'sendirian' => false])

<article class="absolute inset-0 flex flex-col gap-5.25 rounded-34 bg-white p-8.5 text-tinta transition duration-400 ease-lentur not-last:*:invisible nth-last-2:translate-y-4.5 nth-last-2:scale-95 nth-last-2:bg-[#cfc6ff] nth-last-3:translate-y-9 nth-last-3:scale-90 nth-last-3:bg-[#7c69ee] nth-last-[n+4]:hidden data-[arah=lewat]:-translate-x-7/10 data-[arah=lewat]:-rotate-14 data-[arah=lewat]:opacity-0 data-[arah=setuju]:translate-x-7/10 data-[arah=setuju]:rotate-14 data-[arah=setuju]:opacity-0 max-md:p-5.25">
    <div class="flex items-center justify-between gap-3.25">
        <x-kampus.kotak-inisial :nama="$item->nama" />
        <span class="text-right text-redup">Diajukan {{ Illuminate\Support\Carbon::parse($item->diajukan_pada)->locale('id')->diffForHumans() }}</span>
    </div>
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
    <div class="mt-auto flex items-center gap-2 *:flex-1">
        @if ($item->jenis_mata_kuliah === 'teori')
            <form method="POST" action="{{ route('admin.pj.setujui', $item->id) }}">
                @csrf
                @method('PATCH')
                <x-kampus.tombol class="w-full px-3.25">Setujui</x-kampus.tombol>
            </form>
        @endif
        <x-kampus.tombol type="button" jenis="polos" class="px-3.25" data-buka="pengajuan-{{ $item->id }}">Rincian</x-kampus.tombol>
        @unless ($sendirian)
            <x-kampus.tombol-bulat ikon="kanan" class="flex-none!" data-lewati aria-label="Lihat pengajuan berikutnya" />
        @endunless
    </div>
</article>
