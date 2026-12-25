@props(['nyala' => false])

<a {{ $attributes->class('inline-flex min-h-11 items-center gap-2 font-medium') }} role="switch" aria-checked="{{ $nyala ? 'true' : 'false' }}" data-tetap>
    {{ $slot }}
    <x-kampus.sakelar :nyala="$nyala" />
</a>
