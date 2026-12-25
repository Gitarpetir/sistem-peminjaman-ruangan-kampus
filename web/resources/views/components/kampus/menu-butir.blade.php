@props(['butir'])

@php($tag = isset($butir['url']) ? 'a' : 'button')

<{{ $tag }}
    @if ($tag === 'a') href="{{ $butir['url'] }}" @else type="button" @endif
    @if ($butir['aktif']) aria-current="page" @endif
    {{ $attributes->class([
        'group relative flex min-h-11 items-center gap-2 rounded-full px-5.25 font-medium text-[#d8d1ff] transition-colors duration-200 hover:text-white *:relative',
        'aria-[current=page]:font-semibold aria-[current=page]:text-tinta',
        'max-desktop:px-3.25 max-md:min-h-13.75 max-md:flex-col max-md:justify-center max-md:gap-0.5 max-md:px-2 max-md:text-[13px] max-md:leading-[1.2] max-xs:px-0.5',
    ]) }}
>
    @if ($butir['aktif'])
        <span class="absolute! inset-0 rounded-full bg-white [view-transition-name:penanda] max-md:bg-kuning" aria-hidden="true"></span>
    @endif
    <x-kampus.ikon :nama="$butir['ikon']" class="size-5.5 md:hidden" />
    @if (isset($butir['singkat']))
        <span class="max-md:hidden">{{ $butir['label'] }}<span class="max-laptop:hidden"> {{ $butir['ekor'] }}</span></span>
        <span class="md:hidden">{{ $butir['singkat'] }}</span>
    @else
        <span>{{ $butir['label'] }}</span>
    @endif
    @if ($butir['jumlah'])
        <i class="min-w-5.5 rounded-full bg-kuning px-1.25 text-center text-kecil leading-[22px] font-semibold text-tinta not-italic max-md:absolute! max-md:top-1 max-md:left-[calc(50%+6px)] max-md:min-w-5 max-md:leading-[20px] max-md:group-aria-[current=page]:bg-tinta max-md:group-aria-[current=page]:text-white">{{ $butir['jumlah'] }}</i>
    @endif
</{{ $tag }}>
