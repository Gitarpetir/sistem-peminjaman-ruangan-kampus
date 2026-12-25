@inject('layanan', 'App\Services\NotifikasiService')

@php($terbaru = $layanan->terbaru(auth()->user()))

<x-kampus.lembar id="lembar-notifikasi" judul="Notifikasi" :data-tandai-dibaca="route('mahasiswa.notifikasi.dibaca')">
    @if ($terbaru->isEmpty())
        <p class="text-redup">Keputusan admin dan perubahan peminjamanmu muncul di sini.</p>
    @else
        <div class="grid gap-2">
            @foreach ($terbaru as $notifikasi)
                <x-notifikasi.butir :notifikasi="$notifikasi" :tujuan="$layanan->tujuan($notifikasi)" />
            @endforeach
        </div>
        <x-kampus.tombol jenis="polos" :href="route('mahasiswa.notifikasi.index')">Semua notifikasi</x-kampus.tombol>
    @endif
</x-kampus.lembar>
