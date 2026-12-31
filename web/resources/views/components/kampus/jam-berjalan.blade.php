@php($sekarang = now('Asia/Makassar')->locale('id'))

<p {{ $attributes->class('leading-[1.3] text-lavender tabular-nums') }} role="timer" aria-label="Waktu kampus">
    <span class="block text-kecil max-laptop:inline" data-tanggal-berjalan>{{ $sekarang->translatedFormat('D, j M') }}</span>
    <span class="block font-semibold whitespace-nowrap text-white max-laptop:inline"><span data-jam-berjalan>{{ $sekarang->format('H.i.s') }}</span> WITA</span>
</p>
