@props(['samping' => null, 'rapat' => false])

<div {{ $attributes->class([
    'group/belah grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start max-lg:grid-cols-1',
    'gap-13.75 max-laptop:gap-8.5' => $rapat,
    'gap-antar' => ! $rapat,
]) }}>
    <div>{{ $slot }}</div>
    {{ $samping }}
</div>
