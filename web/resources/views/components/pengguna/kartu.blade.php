@props(['peran', 'label', 'nama' => null, 'nomor' => null, 'kolom' => null])

@php
    $contohNama = "Nama {$peran}";
    $inisial = fn (?string $nama) => Str::of($nama)->explode(' ')->filter()->take(2)->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
@endphp

<x-kampus.panel :judul="ucfirst($peran)" {{ $attributes }}>
    <x-slot:kepala>
        <span class="mt-5.25 grid size-22.25 place-items-center rounded-full bg-kuning font-judul text-[33px] font-semibold text-tinta" aria-hidden="true">
            <x-kampus.cermin :nama="$kolom ? 'nama' : null" bentuk="inisial" :kosong="$inisial($contohNama)">{{ $inisial($nama) }}</x-kampus.cermin>
        </span>
    </x-slot:kepala>
    <div class="wrap-anywhere">
        <p class="font-judul text-bagian leading-[1.2] font-semibold">
            <x-kampus.cermin :nama="$kolom ? 'nama' : null" :kosong="$contohNama">{{ $nama }}</x-kampus.cermin>
        </p>
        <p class="mt-2 text-lavender tabular-nums">
            {{ $label }} <x-kampus.cermin :nama="$kolom" kosong="belum diisi">{{ $nomor }}</x-kampus.cermin>
        </p>
    </div>
    {{ $slot }}
</x-kampus.panel>
