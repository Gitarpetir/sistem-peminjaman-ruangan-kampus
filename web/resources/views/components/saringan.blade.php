<form class="mb-5.25 flex flex-wrap gap-3.25" action="{{ $alamat }}" data-cari>
    @if ($petunjuk)
        <label @class(['relative min-w-0', 'basis-full' => $ringkas, 'flex-[1.618] basis-80 max-laptop:basis-72 max-md:basis-full' => ! $ringkas])>
            <x-kampus.ikon nama="cari" class="pointer-events-none absolute top-4 left-5.25 size-6 text-redup" />
            <x-kampus.masukan nama="q" class="appearance-none pl-13.75" type="search" maxlength="100" autocomplete="off" :placeholder="$petunjuk" :aria-label="$petunjuk" :value="$filter['q'] ?? ''" />
        </label>
    @endif

    <div @class(['contents' => ! $ringkas, 'grid basis-full grid-cols-4 gap-3.25 max-md:grid-cols-2 max-md:[&_button]:text-kecil max-xs:[&_button]:px-2! max-xs:[&_[data-pilih-tanggal]_svg]:hidden' => $ringkas]) data-segar="saringan">
        @foreach (Arr::except($filter, ['q', $tanggal]) as $kolom => $nilai)
            <input type="hidden" name="{{ $kolom }}" value="{{ $nilai }}">
        @endforeach
        @if ($tanggal)
            <x-kampus.isian-tanggal class="min-w-0 flex-1 basis-44 max-laptop:[&_button]:pl-3.25 max-md:basis-36" :nama="$tanggal" label="Tanggal" :kini="$filter[$tanggal] ?? ''" :maks="today('Asia/Makassar')->toDateString()" :kosong="$ringkas ? 'Tanggal' : 'Semua tanggal'" lampau tanpa-label />
        @endif
        @foreach ($pemilih as $butir)
            <x-kampus.pemilih
                @class([
                    'min-w-0 flex-1 basis-44 max-laptop:[&_button]:pr-2 max-laptop:[&_button]:pl-3.25',
                    mb_strlen(Arr::first($butir['pilihan'])) > 12
                        ? 'max-md:basis-48'
                        : 'max-md:basis-36',
                ])
                :label="$butir['label']"
                :pilihan="$pilihan($butir['kolom'], $butir['pilihan'], $butir['label'])"
                :kini="$url($butir['kolom'], $filter[$butir['kolom']] ?? null)"
            />
        @endforeach
        {{ $slot }}
    </div>
</form>
