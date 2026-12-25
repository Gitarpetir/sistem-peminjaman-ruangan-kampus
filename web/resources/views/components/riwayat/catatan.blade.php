@props(['catatan'])

@php($id = 'catatan-'.$catatan['id'])

<x-kampus.baris :judul="$catatan['judul']" :keterangan="$catatan['objek']" :data-buka="$id" aria-haspopup="dialog">
    <x-slot:kotak>
        <x-kampus.kotak-tanggal :tanggal="$catatan['waktu']" class="group-hover:bg-white" />
    </x-slot:kotak>
    <span class="max-w-60 truncate text-redup tabular-nums max-md:col-start-2 max-md:max-w-none">{{ $catatan['pelaku'] }}, {{ $catatan['waktu']->format('H.i') }}</span>
</x-kampus.baris>

<x-kampus.lembar :id="$id" :judul="$catatan['judul']" label="Riwayat">
    <dl class="grid gap-3.25">
        @foreach ($catatan['rincian'] as $label => $isi)
            <x-kampus.butir-data :label="$label" class="wrap-anywhere">{{ $isi }}</x-kampus.butir-data>
        @endforeach
    </dl>
</x-kampus.lembar>
