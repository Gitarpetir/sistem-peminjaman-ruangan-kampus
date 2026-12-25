@props(['judul', 'angka' => null, 'satuan' => null, 'terbuka' => true, 'kepala' => null])

<aside {{ $attributes->class('sticky top-5.25 overflow-hidden rounded-34 bg-gelap text-white max-lg:static md:max-lg:grid md:max-lg:bg-adegan md:max-lg:grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)]') }} data-panel>
    <div class="relative z-1 grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-end gap-5.25 bg-dinding px-8.5 pt-8.5 max-lg:px-5.25 max-lg:pt-5.25 md:max-lg:mb-8.5 md:max-lg:bg-none">
        <span class="absolute inset-0 bg-motif-terang bg-right opacity-20 mask-[linear-gradient(200deg,#000,#0000_62%)] md:max-lg:hidden" aria-hidden="true"></span>
        <div class="relative self-center pb-8.5 max-lg:pb-5.25">
            <h2 class="text-sub">{{ $judul }}</h2>
            @if ($angka !== null)
                <p class="mt-3.25 font-judul text-judul leading-none font-semibold text-kuning tabular-nums">{{ $angka }}</p>
            @endif
            @if ($satuan)
                <p class="mt-2 text-lavender">{{ $satuan }}</p>
            @endif
            {{ $kepala }}
        </div>
        <x-kampus.pintu-berdiri class="w-full max-w-34 justify-self-end" :terbuka="$terbuka" />
    </div>
    <div class="grid content-center gap-5.25 p-8.5 max-lg:p-5.25 md:max-lg:pb-13.75">
        {{ $slot }}
    </div>
</aside>
