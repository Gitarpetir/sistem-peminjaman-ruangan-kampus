@props(['menu'])

@php($sisa = $menu->where('sisa', true))

<nav
    class="flex gap-0.5 rounded-full bg-white/9 p-1.25 max-desktop:justify-self-center max-md:fixed max-md:inset-x-3 max-md:bottom-[max(12px,env(safe-area-inset-bottom))] max-md:z-6 max-md:grid max-md:auto-cols-[minmax(max-content,1fr)] max-md:grid-flow-col max-md:bg-tinta max-md:shadow-[0_10px_34px_#0f064059] max-xs:inset-x-1.5"
    aria-label="Menu utama"
    data-menu
>
    @foreach ($menu as $butir)
        <x-kampus.menu-butir :butir="$butir" @class(['max-lg:hidden' => $butir['sisa']]) />
    @endforeach

    @if ($sisa->isNotEmpty())
        <x-kampus.menu-butir
            :butir="['label' => 'Lainnya', 'ikon' => 'lainnya', 'aktif' => $sisa->contains('aktif', true), 'jumlah' => 0]"
            class="lg:hidden"
            data-buka="lembar-lainnya"
        />
    @endif
</nav>
