@props(['id' => null])
@inject('ringkasan', 'App\Services\RingkasanService')

@if ($semester = $ringkasan->semester($id))
    <aside class="sticky top-5.25 max-lg:static">
        <x-kampus.kartu-emas>
            <div>
                <p class="font-semibold">{{ $semester['nama'] }}</p>
                <p class="mt-3.25 font-judul text-judul leading-none font-semibold tabular-nums">{{ $semester['minggu'] ? 'Minggu '.$semester['minggu'] : 'Segera' }}</p>
                <p class="mt-2">dari {{ $semester['total_minggu'] }} minggu</p>
            </div>
            <span class="h-2 overflow-hidden rounded-full bg-white/50" aria-hidden="true">
                <span class="block h-full rounded-full bg-tinta" style="width:{{ round($semester['minggu'] / $semester['total_minggu'] * 100, 1) }}%"></span>
            </span>
            <dl class="grid grid-cols-2 gap-5.25">
                @foreach (['Kelas dibuka' => $semester['kelas'], 'Belum ada PJ' => $semester['tanpa_pj']] as $label => $jumlah)
                    <div class="flex flex-col-reverse">
                        <dt>{{ $label }}</dt>
                        <dd class="font-judul text-bagian leading-[1.3] font-semibold tabular-nums">{{ $jumlah }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-kampus.kartu-emas>
    </aside>
@endif
