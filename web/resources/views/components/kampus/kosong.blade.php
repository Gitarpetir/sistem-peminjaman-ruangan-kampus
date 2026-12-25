@props(['judul'])

<div {{ $attributes->class('relative overflow-hidden rounded-34 bg-kabut pt-8.5 text-center text-redup group-has-data-panel/belah:grid group-has-data-panel/belah:content-center group-has-data-panel/belah:pb-8.5 lg:group-has-data-panel/belah:aspect-[1.618]') }}>
    <span class="absolute inset-0 bg-motif-biru opacity-6 mask-[radial-gradient(60%_80%_at_50%_40%,#0000_30%,#000)]" aria-hidden="true"></span>
    <div class="relative px-5.25">
        <h2 class="mb-2 text-tinta">{{ $judul }}</h2>
        {{ $slot }}
    </div>
    <x-kampus.pintu-berdiri class="z-1 mx-auto group-has-data-panel/belah:hidden mt-8.5 w-27.5 max-md:mt-5.25 max-md:w-22.25" terbuka />
    <div class="h-8.5 bg-kabut-pekat group-has-data-panel/belah:hidden"></div>
</div>
