@props(['judul'])

<div {{ $attributes->class('relative overflow-hidden rounded-34 bg-kabut px-5.25 pt-8.5 text-center text-redup') }}>
    <span class="absolute inset-0 bg-motif-biru opacity-8 mask-[radial-gradient(60%_80%_at_50%_40%,#0000_30%,#000)]" aria-hidden="true"></span>
    <div class="relative">
        <h2 class="mb-2 text-tinta">{{ $judul }}</h2>
        {{ $slot }}
        <span class="pintu mx-auto mt-5.25 block w-22.25" data-terbuka="true" aria-hidden="true"><x-kampus.pintu /></span>
    </div>
</div>
