@props(['ruangans', 'rute', 'semua'])
@inject('ketersediaan', 'App\Services\KetersediaanService')

@php($pemakaian = $ketersediaan->pemakaianHariIni($ruangans))

<div data-segar="hasil">
    <p class="sr-only" role="status">{{ $ruangans->count() }} ruangan ditemukan</p>
    @if ($ruangans->isEmpty())
        <x-kampus.kosong judul="Tidak ada ruangan yang cocok">
            <p>Coba kata lain atau kurangi saringannya.</p>
            <x-kampus.tombol jenis="polos" class="mt-5.25 bg-white" :href="$semua">Tampilkan semua</x-kampus.tombol>
        </x-kampus.kosong>
    @else
        <div class="grid grid-cols-4 gap-5.25 max-laptop:grid-cols-2 max-md:gap-3.25">
            @foreach ($ruangans as $ruangan)
                <x-kampus.kartu-ruang :ruangan="$ruangan" :pemakaian="$pemakaian[$ruangan->id]" :href="route($rute, $ruangan)" />
            @endforeach
        </div>
    @endif
</div>
