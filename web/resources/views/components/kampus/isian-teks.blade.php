@props(['nama', 'label', 'nilai' => null, 'petunjuk' => null, 'lebar' => null])

<x-kampus.isian :label="$label" :untuk="$nama" :petunjuk="$petunjuk" :class="$lebar">
    <x-kampus.masukan :nama="$nama" :value="old($nama, $nilai)" autocomplete="off" :aria-describedby="$errors->has($nama) ? 'salah-'.$nama : null" {{ $attributes }} />
    <x-kampus.salah :nama="$nama" />
</x-kampus.isian>
