@props(['jenis' => 'baik'])

<p {{ $attributes->class([
    'rounded-13 px-5.25 py-3.25 font-medium',
    match ($jenis) {
        'buruk' => 'bg-merah-muda text-[#86160f]',
        'awas' => 'bg-kuning-muda text-[#4a3500]',
        default => 'bg-hijau-muda text-[#0c5f38]',
    },
]) }}>{{ $slot }}</p>
