@props(['menu'])

@php($sisa = $menu->where('sisa', true))

<nav class="menu" aria-label="Menu utama">
    @foreach ($menu as $butir)
        <a href="{{ $butir['url'] }}" @class(['menu-sisa' => $butir['sisa']]) @if ($butir['aktif']) aria-current="page" @endif>
            <x-kampus.ikon :nama="$butir['ikon']" />
            @if ($butir['ikon'] === 'kelas' && ! $butir['sisa'] && $butir['label'] !== 'Kelas')
                <span class="hanya-lebar">Mata kuliah<span class="ekor"> saya</span></span>
                <span class="hanya-hp">Kelas</span>
            @else
                <span>{{ $butir['label'] }}</span>
            @endif
            @if ($butir['jumlah'])
                <i>{{ $butir['jumlah'] }}</i>
            @endif
        </a>
    @endforeach

    @if ($sisa->isNotEmpty())
        <button type="button" class="menu-lainnya" data-buka="lembar-lainnya" @if ($sisa->contains('aktif', true)) aria-current="page" @endif>
            <x-kampus.ikon nama="lainnya" />
            <span>Lainnya</span>
        </button>
    @endif
</nav>
