@props(['status'])

@if ($status)
    <p {{ $attributes->class('mt-5.25 text-redup') }}>
        @if ($status === 'disaring')
            Hapus saringan dulu untuk memilih jam yang kosong.
        @else
            {{ $slot }}
        @endif
    </p>
@endif
