@php
    $salah = collect($errors->getMessages())->filter(fn ($pesan, string $kolom) => str_starts_with($kolom, 'baris.'))->flatten();
@endphp

@if ($salah->isNotEmpty())
    <section {{ $attributes->class('grid gap-3.25') }} role="alert">
        <x-kampus.pesan jenis="buruk">{{ $salah->count() }} isian perlu diperbaiki. Belum ada data yang tersimpan.</x-kampus.pesan>
        <ul class="grid max-h-110 overflow-y-auto scrollbar-thin">
            @foreach ($salah as $pesan)
                <li class="border-b border-garis py-3.25">{{ $pesan }}</li>
            @endforeach
        </ul>
    </section>
@endif
