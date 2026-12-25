@props(['id', 'judul', 'label' => null])

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-judul"
    data-lembar
    {{ $attributes->class([
        'fixed inset-auto top-[38.2%] left-1/2 m-0 h-fit max-h-[calc(100dvh-32px)] w-[min(460px,100%-32px)] max-w-none -translate-x-1/2 -translate-y-[38.2%] overflow-y-auto rounded-34 border-0 bg-white p-0 text-inherit',
        'backdrop:bg-gelap/65 open:animate-lembar max-md:inset-[auto_8px_8px] max-md:max-h-[88%] max-md:w-auto max-md:translate-none max-md:open:animate-lembar-naik',
    ]) }}
>
    <div class="grid content-start gap-8.5 p-8.5 max-md:gap-5.25 max-md:p-5.25">
        <header class="flex items-start justify-between gap-3.25">
            <div>
                @if ($label)
                    <span class="text-redup">{{ $label }}</span>
                @endif
                <h2 id="{{ $id }}-judul" class="mt-2 text-[26px]">{{ $judul }}</h2>
            </div>
            <x-kampus.tombol-bulat ikon="silang" data-tutup aria-label="Tutup" />
        </header>

        {{ $slot }}
    </div>
</dialog>
