@props(['daftar'])

@if ($daftar->hasPages())
    <nav class="mt-8.5 flex items-center justify-center gap-5.25 tabular-nums" aria-label="Halaman">
        @if ($daftar->onFirstPage())
            <x-kampus.tombol-bulat ikon="kiri" disabled aria-label="Halaman sebelumnya" />
        @else
            <x-kampus.tombol-bulat ikon="kiri" :href="$daftar->previousPageUrl()" aria-label="Halaman sebelumnya" />
        @endif
        <span>{{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
        @if ($daftar->hasMorePages())
            <x-kampus.tombol-bulat ikon="kanan" :href="$daftar->nextPageUrl()" aria-label="Halaman berikutnya" />
        @else
            <x-kampus.tombol-bulat ikon="kanan" disabled aria-label="Halaman berikutnya" />
        @endif
    </nav>
@endif
