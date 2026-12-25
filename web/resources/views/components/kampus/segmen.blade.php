@props(['label', 'pilihan'])

<div {{ $attributes->class('inline-flex rounded-13 bg-[#ebe7fb] p-1.25 max-md:w-full') }} role="group" aria-label="{{ $label }}">
    @foreach ($pilihan as $butir)
        <a
            href="{{ $butir['url'] }}"
            data-tetap
            @if ($butir['aktif']) aria-current="true" @endif
            class="grid min-h-11 place-items-center rounded-lg px-5.25 font-medium text-redup transition-colors duration-200 hover:text-tinta aria-[current=true]:bg-white aria-[current=true]:font-semibold aria-[current=true]:text-tinta aria-[current=true]:shadow-[0_2px_8px_#1e0f7824] max-md:flex-1 max-md:px-0"
        >{{ $butir['label'] }}</a>
    @endforeach
</div>
