@props(['nama' => 'file', 'judul'])

<label
    {{ $attributes->class('grid cursor-pointer justify-items-center gap-2 rounded-34 border-2 border-dashed border-kabut-pekat bg-kabut px-5.25 py-13.75 text-center transition-colors duration-200 hover:border-biru hover:bg-kabut-tua has-focus-visible:border-biru data-diseret:border-biru data-diseret:bg-kabut-tua') }}
    data-unggah
>
    <input class="sr-only" type="file" name="{{ $nama }}" accept=".xlsx" required>
    <span class="mb-2 grid size-17 place-items-center rounded-full bg-white text-biru" aria-hidden="true"><x-kampus.ikon nama="unggah" class="size-8.5" /></span>
    <b class="font-judul text-sub font-semibold wrap-anywhere" data-nama-berkas>{{ $judul }}</b>
    <span class="text-redup" data-keterangan-berkas>Seret ke sini atau klik untuk memilih. Format .xlsx, maksimal 2 MB.</span>
</label>
