@props(['judul', 'angka' => null, 'satuan' => null, 'pintu' => null, 'lab' => false])

<aside {{ $attributes->class('sticky top-5.25 overflow-hidden rounded-34 bg-langit p-8.5 text-white max-lg:static max-md:p-5.25') }}>
    <span class="absolute inset-0 bg-motif-terang bg-right opacity-20 mask-[linear-gradient(200deg,#000,#0000_55%)]" aria-hidden="true"></span>
    <div class="relative grid gap-5.25">
        <div class="flex items-start justify-between gap-5.25">
            <div>
                <h2 class="text-sub">{{ $judul }}</h2>
                @if ($angka !== null)
                    <p class="mt-3.25 font-judul text-judul leading-none font-semibold text-kuning tabular-nums">{{ $angka }}</p>
                @endif
                @if ($satuan)
                    <p class="mt-2 text-lavender">{{ $satuan }}</p>
                @endif
            </div>
            @if ($pintu !== null)
                <span @class(['pintu block w-17 flex-none [&_.sinar]:hidden', 'lab' => $lab]) data-terbuka="{{ $pintu ? 'true' : 'false' }}" aria-hidden="true"><x-kampus.pintu :lab="$lab" /></span>
            @endif
        </div>
        {{ $slot }}
    </div>
</aside>
