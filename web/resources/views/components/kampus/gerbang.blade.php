@props(['terbuka' => true])

<div
    class="gerbang relative m-3.25 flex flex-col items-center justify-end overflow-hidden rounded-34 bg-gerbang max-md:-order-1 max-md:m-0 max-md:h-79 max-md:rounded-t-none"
    data-gerbang
    @unless ($terbuka) data-tertutup @endunless
>
    <span class="absolute inset-[0_0_16%] bg-motif-terang bg-top opacity-24 mask-[radial-gradient(70%_70%_at_50%_45%,#0000_35%,#000)]" aria-hidden="true"></span>
    <img class="relative mb-sedang w-[min(144px,13vh)] drop-shadow-[0_10px_18px_#0006] max-md:mb-3.25 max-md:w-19" src="{{ asset('images/ulm.webp') }}" width="320" height="322" alt="Lambang Universitas Lambung Mangkurat">
    <span class="pintu relative mb-[4%] block w-[min(55%,29vh)] max-md:mb-0 max-md:w-24.5" data-terbuka="{{ $terbuka ? 'true' : 'false' }}" aria-hidden="true">
        <x-kampus.pintu />
    </span>
</div>
