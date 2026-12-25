@props(['kegiatan', 'letak' => 'kolom', 'keterangan' => null])

@php
    $jenis = $kegiatan['jenis_kegiatan'] ?? 'peminjaman';
    $dipindahkan = $kegiatan['jenis'] === 'perubahan_sementara';
    $dariKelas = $jenis !== 'peminjaman';
    $judul = $kegiatan['mata_kuliah'] ?? $kegiatan['keperluan'] ?? $kegiatan['judul'];
    $jam = "{$kegiatan['jam_mulai']}–{$kegiatan['jam_selesai']}";
    $label = ucfirst($jenis).($dipindahkan ? ', dipindahkan sementara' : '');
    $rincian = array_filter([
        'Ruangan' => $kegiatan['ruangan'],
        'Tanggal' => $kegiatan['tanggal_label'],
        'Jam' => "{$jam} WITA",
        'Kelas' => $kegiatan['kelas'] ?? null,
        'PJ' => $dariKelas ? ($kegiatan['pj'] ?? 'Belum ada') : null,
        'Perubahan' => $kegiatan['keterangan_perubahan'] ?? null,
        'Peminjam' => $dariKelas ? null : ($kegiatan['peminjam'] ?? 'Hanya terlihat oleh peminjam dan admin'),
        'Keperluan' => $kegiatan['keperluan'] ?? null,
    ]);
    $tautan = match (true) {
        isset($kegiatan['jadwal_id']) => ['teks' => 'Ubah jadwal tetap', 'url' => route('admin.jadwal.edit', $kegiatan['jadwal_id'])],
        isset($kegiatan['peminjaman_id']) => ['teks' => 'Buka peminjaman', 'url' => route(auth()->user()->role.'.peminjaman.index', ['buka' => $kegiatan['peminjaman_id']])],
        default => null,
    };
@endphp

<button
    type="button"
    data-kegiatan="{{ json_encode(['judul' => $judul, 'jenis' => $label, 'rincian' => $rincian, 'tautan' => $tautan], JSON_UNESCAPED_UNICODE) }}"
    aria-label="{{ $judul }}, {{ $label }}, {{ $kegiatan['ruangan'] }}, {{ $jam }}"
    {{ $attributes->class([
        'gap-0.5 overflow-hidden text-left leading-[1.2] transition duration-250 ease-lentur hover:z-3 hover:-translate-y-0.5 hover:shadow-[0_8px_22px_#1e0f7838]',
        match ($jenis) {
            'praktikum' => 'bg-praktikum text-white',
            'peminjaman' => 'bg-peminjaman text-[#3b2a00]',
            default => 'bg-kuliah text-[#1f0c85]',
        },
        match ($letak) {
            'lajur' => 'absolute inset-y-1.25 flex flex-col justify-center rounded-13 px-2 py-0.5',
            'agenda' => 'grid w-full grid-cols-[minmax(0,1fr)_105px] items-center gap-x-3.25 gap-y-1.25 rounded-21 px-5.25 py-3.25 max-xs:px-3.25',
            default => 'absolute inset-x-1.25 flex flex-col rounded-13 p-3.25 lg:max-desktop:inset-x-0.5 lg:max-desktop:p-2',
        },
    ]) }}
>
    <b @class([
        'font-semibold',
        'line-clamp-2 max-desktop:line-clamp-3 max-desktop:text-kecil max-desktop:leading-[1.2]' => $letak === 'lajur',
        'line-clamp-3 lg:max-desktop:line-clamp-4 lg:max-desktop:text-kecil lg:max-desktop:leading-[1.2] lg:max-desktop:wrap-anywhere' => $letak === 'kolom',
        'line-clamp-4' => $letak === 'agenda',
    ])>{{ $judul }}</b>
    <small class="text-kecil leading-[1.2] whitespace-nowrap tabular-nums max-desktop:tracking-[-.02em]">
        {{ $dipindahkan ? '↪ ' : '' }}{{ $jam }}
        @if ($keterangan)
            <span class="block truncate">{{ $keterangan }}</span>
        @endif
    </small>
</button>
