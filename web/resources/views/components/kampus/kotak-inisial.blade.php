@props(['nama'])

<x-kampus.kotak {{ $attributes->class('font-judul text-sub font-semibold text-biru-tua group-hover:bg-white') }} aria-hidden="true">{{ Str::of($nama)->explode(' ')->filter()->take(2)->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('') }}</x-kampus.kotak>
