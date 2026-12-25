@props(['lab' => false, 'padam' => false])

<span {{ $attributes->class([
    'block overflow-hidden [&>svg]:size-full',
    'bg-[linear-gradient(#0000_75.6%,#d99a00_0),linear-gradient(#8d7dff,#5a41f2)]' => $lab,
    'bg-[linear-gradient(#0000_73.4%,#d99a00_0),linear-gradient(#fff3c9,var(--color-kuning))]' => ! $lab,
    'opacity-50 grayscale' => $padam,
]) }}>
    <x-kampus.isi-ruang :lab="$lab" muat="meet" />
</span>
