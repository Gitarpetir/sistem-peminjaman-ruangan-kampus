@php
    $tulis = fn (string $tanggal) => Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y');
@endphp

<div>
    <span class="text-redup">{{ ucfirst($jadwal->jenis_kegiatan) }}</span>
    <h2 class="mt-1.25 text-sub">{{ $jadwal->mataKuliah->nama }}, {{ $jadwal->kelas->nama }}</h2>
    <p class="mt-2 font-medium tabular-nums">{{ App\Services\TemplateExcelJadwal::HARI[$jadwal->hari] }}, {{ $jadwal->rentang_jam }}</p>
    @if ($ruangan)
        <p class="text-redup">{{ $ruangan->nama }}</p>
    @endif
</div>

@if ($masalah)
    <x-kampus.pesan jenis="buruk">{{ $masalah }}</x-kampus.pesan>
@elseif ($tanggal === [])
    <x-kampus.pesan jenis="buruk">Tidak ada pertemuan mendatang pada hari dan jam ini.</x-kampus.pesan>
@elseif ($bentrok->isNotEmpty())
    <x-jadwal.daftar-bentrok :bentrok="$bentrok" />
@else
    @if ($ruangan)
        <x-kampus.pesan>Kosong di semua pertemuan</x-kampus.pesan>
    @endif
    <p class="text-redup">{{ count($tanggal) }} pertemuan, {{ $tulis($tanggal[0]) }} sampai {{ $tulis(end($tanggal)) }}.{{ $ruangan ? '' : ' Pilih ruangan yang kosong.' }}</p>
@endif
