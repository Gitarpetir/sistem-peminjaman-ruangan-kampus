@props(['butir'])

@php($terbanyak = max(1, collect($butir)->max('jumlah')))

<ul class="-mx-3.25 grid gap-0.5">
    @foreach ($butir as ['label' => $label, 'jumlah' => $jumlah, 'url' => $url])
        <li>
            <a class="grid min-h-11 grid-cols-[minmax(0,1fr)_auto] content-center gap-x-3.25 gap-y-1.25 rounded-13 px-3.25 py-2 transition-colors duration-200 hover:bg-white/10" href="{{ $url }}">
                <span>{{ $label }}</span>
                <b class="font-semibold tabular-nums">{{ $jumlah }}</b>
                <span class="col-span-full h-1.25 overflow-hidden rounded-full bg-white/12" aria-hidden="true">
                    <span class="block h-full rounded-full bg-lila" style="width:{{ round($jumlah / $terbanyak * 100, 1) }}%"></span>
                </span>
            </a>
        </li>
    @endforeach
</ul>
