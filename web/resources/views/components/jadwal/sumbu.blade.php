<div {{ $attributes->class('relative text-kecil text-redup tabular-nums') }} aria-hidden="true">
    @foreach ([8, 10, 12, 14, 16] as $jam)
        <span class="absolute -translate-y-1/2" style="top:{{ ($jam - 6) / 12 * 100 }}%">{{ sprintf('%02d.00', $jam) }}</span>
    @endforeach
</div>
