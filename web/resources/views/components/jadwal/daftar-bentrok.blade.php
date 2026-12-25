@props(['bentrok', 'maksimal' => 3])

<div {{ $attributes->class('grid gap-3.25') }}>
    <x-kampus.pesan jenis="buruk">Bentrok pada {{ $bentrok->pluck('tanggal')->unique()->count() }} tanggal</x-kampus.pesan>
    <ul class="grid gap-3.25">
        @foreach ($bentrok->take($maksimal) as $butir)
            <li>
                <b class="block font-semibold">{{ $butir['keterangan'] }}</b>
                <span class="text-redup tabular-nums">{{ Illuminate\Support\Carbon::parse($butir['tanggal'])->locale('id')->translatedFormat('l, j F Y') }}, {{ str_replace(':', '.', $butir['jam_mulai'].'–'.$butir['jam_selesai']) }}</span>
                <span class="block text-redup">{{ $butir['penyebab'] === 'kelas' ? "Kelas ini sudah punya jadwal di {$butir['ruangan']}" : $butir['ruangan'] }}</span>
            </li>
        @endforeach
    </ul>
    @if ($bentrok->count() > $maksimal)
        <p class="text-redup">dan {{ $bentrok->count() - $maksimal }} lagi</p>
    @endif
</div>
