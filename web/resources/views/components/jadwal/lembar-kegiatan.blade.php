<x-kampus.lembar id="lembar-kegiatan" judul="Kegiatan" label="Jenis">
    <dl class="grid gap-3.25" data-rincian></dl>
    <div class="grid gap-2">
        <x-kampus.tombol href="#" data-tautan hidden>Buka</x-kampus.tombol>
        <form class="grid" method="POST" data-kembalikan hidden>
            @csrf
            @method('PATCH')
            <x-kampus.tombol jenis="polos">Kembalikan ke jadwal asal</x-kampus.tombol>
        </form>
    </div>
    <template data-butir>
        <x-kampus.butir-data label="" />
    </template>
</x-kampus.lembar>
