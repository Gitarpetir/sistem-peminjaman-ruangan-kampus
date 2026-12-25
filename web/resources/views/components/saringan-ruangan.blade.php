@php
    $jenis = $sebagaiUrl('jenis', $pilihanJenis());
    $kapasitas = $sebagaiUrl('kapasitas_min', $pilihanKapasitas($daftarKapasitas, $filter['kapasitas_min'] ?? null));
@endphp

<form class="mb-8.5 grid grid-cols-[minmax(0,1.618fr)_repeat(3,minmax(0,1fr))] gap-3.25 max-laptop:grid-cols-2 max-md:mb-5.25 max-md:grid-cols-[minmax(0,1fr)_auto]" action="{{ $alamat }}" data-cari>
    <label class="relative">
        <x-kampus.ikon nama="cari" class="pointer-events-none absolute top-4 left-5.25 size-6 text-redup" />
        <x-kampus.masukan nama="q" class="appearance-none pl-13.75" type="search" maxlength="100" autocomplete="off" placeholder="Cari nama atau kode" aria-label="Cari nama atau kode ruangan" :value="$filter['q'] ?? ''" />
    </label>

    <div class="contents" data-segar="saringan">
        @foreach (Arr::except($filter, 'q') as $kolom => $nilai)
            @foreach (Arr::wrap($nilai) as $butir)
                <input type="hidden" name="{{ is_array($nilai) ? "{$kolom}[]" : $kolom }}" value="{{ $butir }}">
            @endforeach
        @endforeach
        <x-kampus.pemilih class="max-md:hidden" label="Jenis ruangan" :pilihan="$jenis" :kini="$url()" />
        <x-kampus.pemilih class="max-md:hidden" label="Kapasitas" :pilihan="$kapasitas" :kini="$url()" />
        <x-kampus.pemilih class="max-md:hidden" label="Fasilitas" :pilihan="$pilihanFasilitas()" :kini="$url()" />
        <button type="button" class="min-h-11 px-2 font-semibold text-biru md:hidden" data-buka="lembar-saring">Saring{{ $jumlahSaringan() ? " ({$jumlahSaringan()})" : '' }}</button>
    </div>
</form>

@push('modals')
    <x-kampus.lembar id="lembar-saring" judul="Saring ruangan">
        <form class="grid gap-5.25" action="{{ $alamat }}" data-segar="lembar">
            <input type="hidden" name="q" value="{{ $filter['q'] ?? '' }}">
            <div class="grid gap-2">
                <span class="font-semibold">Jenis ruangan</span>
                <x-kampus.pemilih label="Jenis ruangan" nama="jenis" :pilihan="$pilihanJenis()" :kini="$filter['jenis'] ?? ''" />
            </div>
            <div class="grid gap-2">
                <span class="font-semibold">Kapasitas</span>
                <x-kampus.pemilih label="Kapasitas" nama="kapasitas_min" :pilihan="$pilihanKapasitas($daftarKapasitas, $filter['kapasitas_min'] ?? null)" :kini="$filter['kapasitas_min'] ?? ''" />
            </div>
            <fieldset>
                <legend class="font-semibold">Fasilitas</legend>
                <x-kampus.centang name="komputer" value="1" :checked="isset($filter['komputer'])">Komputer</x-kampus.centang>
                @foreach ($daftarFasilitas as $fasilitas)
                    <x-kampus.centang name="fasilitas[]" :value="$fasilitas->id" :checked="$memilihFasilitas($fasilitas->id)">{{ $fasilitas->nama }}</x-kampus.centang>
                @endforeach
            </fieldset>
            <div class="grid gap-2">
                <x-kampus.tombol>Terapkan</x-kampus.tombol>
                @if ($jumlahSaringan())
                    <x-kampus.tombol jenis="polos" :href="$url(['jenis' => null, 'kapasitas_min' => null, 'fasilitas' => null, 'komputer' => null])">Hapus saringan</x-kampus.tombol>
                @endif
            </div>
        </form>
    </x-kampus.lembar>
@endpush
