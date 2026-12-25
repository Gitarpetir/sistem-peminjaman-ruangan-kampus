@props(['nama'])

@php
    $jalur = [
        'centang' => '<path d="m5.5 12.5 4 4 9-9"/>',
        'mata' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/><path class="coret" d="M4 4l16 16"/>',
    ];
@endphp

<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $jalur[$nama] !!}</svg>
