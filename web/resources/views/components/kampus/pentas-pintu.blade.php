@props(['mendatar' => false])

<div @class([
    'relative z-1 grid items-end justify-items-center bg-dinding px-8.5 pt-8.5 max-lg:pt-5.25',
    'max-lg:mb-8.5 max-lg:bg-none max-lg:px-3.25' => $mendatar,
])>
    <span @class(['absolute inset-0 bg-motif-terang bg-right opacity-20 mask-[linear-gradient(200deg,#000,#0000_62%)]', 'max-lg:hidden' => $mendatar]) aria-hidden="true"></span>
    @foreach (['kelas' => false, 'laboratorium' => true] as $jenis => $lab)
        <x-kampus.pintu-berdiri :class="$mendatar ? 'w-1/2 max-lg:w-[61.8%]' : 'w-1/2 max-lg:w-27.5'" :lab="$lab" :data-pintu-jenis="$jenis" :hidden="$lab" />
    @endforeach
</div>
