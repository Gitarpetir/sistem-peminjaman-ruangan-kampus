<div class="relative z-1 grid items-end justify-items-center bg-dinding px-8.5 pt-8.5 max-lg:px-3.25 max-lg:pt-5.25">
    <span class="absolute inset-0 bg-motif-terang bg-right opacity-20 mask-[linear-gradient(200deg,#000,#0000_62%)]" aria-hidden="true"></span>
    @foreach (['kelas' => false, 'laboratorium' => true] as $jenis => $lab)
        <x-kampus.pintu-berdiri class="w-1/2 max-lg:w-[61.8%]" :lab="$lab" :data-pintu-jenis="$jenis" :hidden="$lab" />
    @endforeach
</div>
