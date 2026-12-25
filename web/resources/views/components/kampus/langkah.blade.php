@props(['judul', 'daftar'])

<div {{ $attributes->class('grid gap-5.25') }}>
    <h2 class="text-sub">{{ $judul }}</h2>
    <ol class="grid gap-3.25">
        @foreach ($daftar as $isi)
            <li class="grid grid-cols-[34px_minmax(0,1fr)] gap-3.25">
                <span class="grid size-8.5 place-items-center rounded-full bg-kuning font-judul font-semibold text-tinta" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="pt-1 leading-[1.5]">{{ $isi }}</span>
            </li>
        @endforeach
    </ol>
</div>
