<form class="mb-5.25 flex flex-wrap gap-3.25" action="{{ $alamat }}" data-cari>
    <label class="relative min-w-0 flex-[1.618] basis-80 max-laptop:basis-72 max-md:basis-full">
        <x-kampus.ikon nama="cari" class="pointer-events-none absolute top-4 left-5.25 size-6 text-redup" />
        <x-kampus.masukan nama="q" class="appearance-none pl-13.75" type="search" maxlength="100" autocomplete="off" :placeholder="$petunjuk" :aria-label="$petunjuk" :value="$filter['q'] ?? ''" />
    </label>

    <div class="contents" data-segar="saringan">
        @foreach (Arr::except($filter, 'q') as $kolom => $nilai)
            <input type="hidden" name="{{ $kolom }}" value="{{ $nilai }}">
        @endforeach
        @foreach ($pemilih as $butir)
            <x-kampus.pemilih
                @class([
                    'min-w-0 flex-1 basis-44 max-laptop:[&_button]:pr-2 max-laptop:[&_button]:pl-3.25',
                    mb_strlen(Arr::first($butir['pilihan'])) > 12
                        ? 'max-md:basis-48'
                        : 'max-md:basis-36',
                ])
                :label="$butir['label']"
                :pilihan="$pilihan($butir['kolom'], $butir['pilihan'])"
                :kini="$url($butir['kolom'], $filter[$butir['kolom']] ?? null)"
            />
        @endforeach
        {{ $slot }}
    </div>
</form>
