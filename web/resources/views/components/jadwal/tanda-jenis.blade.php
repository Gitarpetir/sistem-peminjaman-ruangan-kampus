@props(['jenis'])

<span {{ $attributes->class([
    'grid size-4 flex-none place-items-center rounded-[5px] text-[12px] leading-none',
    match ($jenis) {
        'praktikum' => 'bg-biru',
        'peminjaman' => 'bg-kuning',
        'perubahan_sementara' => 'bg-kabut-pekat text-tinta',
        default => 'bg-lavender',
    },
]) }} aria-hidden="true">{{ $jenis === 'perubahan_sementara' ? '↪' : '' }}</span>
