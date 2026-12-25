@props(['judul'])

<div {{ $attributes->class('rounded-34 bg-kabut px-5.25 py-13.75 text-center text-redup') }}>
    <h2 class="mb-2 text-tinta">{{ $judul }}</h2>
    {{ $slot }}
</div>
