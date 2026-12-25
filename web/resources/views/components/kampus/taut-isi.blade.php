@props(['tujuan', 'isi'])

<button type="button" {{ $attributes->class('min-h-11 justify-self-start font-semibold text-biru underline-offset-5 hover:underline') }} data-isi="{{ $isi }}" data-tujuan="{{ $tujuan }}">{{ $slot }}</button>
