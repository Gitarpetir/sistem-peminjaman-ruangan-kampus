@props(['nama'])

@php
    $jalur = [
        'centang' => '<path d="m5.5 12.5 4 4 9-9"/>',
        'mata' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/><path class="coret" d="M4 4l16 16"/>',
        'lonceng' => '<path d="M6 10a6 6 0 0 1 12 0c0 5 2 6 2 7H4c0-1 2-2 2-7zM10 20h4"/>',
        'cari' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'silang' => '<path d="m7 7 10 10M17 7 7 17"/>',
        'kiri' => '<path d="M14.5 6 8.5 12l6 6"/>',
        'kanan' => '<path d="m9.5 6 6 6-6 6"/>',
        'bawah' => '<path d="m6 9.5 6 6 6-6"/>',
        'kurang' => '<path d="M6 12h12"/>',
        'tambah' => '<path d="M6 12h12M12 6v12"/>',
        'beranda' => '<path d="M4 11 12 4l8 7v9h-5v-6H9v6H4z"/>',
        'jadwal' => '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
        'ruangan' => '<path d="M6 20V4h12v16M3 20h18M14 12h1"/>',
        'peminjaman' => '<path d="M6 4h12v16H6zM9 9h6M9 13h6M9 17h3"/>',
        'kelas' => '<path d="M4 5h16v11H4zM12 16v4M8 20h8"/>',
        'pj' => '<path d="M4 5h16v11H4zM12 16v4M8 20h8"/>',
        'lainnya' => '<path d="M5 7h14M5 12h14M5 17h14"/>',
        'pengajuan' => '<path d="M4 13h4l2 3h4l2-3h4M4 13l3-8h10l3 8v6H4z"/>',
        'pengguna' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1-4 4-6 8-6s7 2 8 6"/>',
        'unggah' => '<path d="M12 15V4.5M7.5 9 12 4.5 16.5 9M4.5 15.5v4h15v-4"/>',
        'dosen' => '<path d="M2.5 9 12 4.5 21.5 9 12 13.5zM6.5 11v5.5c3 2.5 8 2.5 11 0V11M21.5 9v5"/>',
        'pesan' => '<path d="M4 5h16v11h-8l-4.5 4v-4H4zM8 9.5h8M8 12.5h5"/>',
        'keluar' => '<path d="M10 4H5v16h5M9.5 12H20M16 8l4 4-4 4"/>',
        'riwayat' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    ];
@endphp

<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $jalur[$nama] !!}</svg>
