@props(['items' => []])

@if (count($items) > 0)
    <section class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
        <h2 class="font-semibold">Jadwal yang bentrok ({{ count($items) }})</h2>
        <ul class="mt-2 max-h-72 space-y-2 overflow-y-auto">
            @foreach ($items as $item)
                <li class="rounded-lg bg-white px-3 py-2">
                    <span class="font-medium">{{ \Illuminate\Support\Carbon::parse($item['tanggal'])->locale('id')->translatedFormat('l, d F Y') }}</span>
                    · {{ $item['jam_mulai'] }}–{{ $item['jam_selesai'] }} WITA · {{ $item['ruangan'] }}
                    <span class="block text-xs text-slate-600">
                        {{ $item['keterangan'] }}{{ $item['penyebab'] === 'kelas' ? ' · kelas yang sama' : '' }}
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
