@props(['kegiatan'])

@php
    $jenis = $kegiatan['jenis_kegiatan'] ?? 'peminjaman';
    $dariKelas = $jenis !== 'peminjaman';
    $judul = $kegiatan['mata_kuliah'] ?? $kegiatan['keperluan'] ?? $kegiatan['judul'];
    $jam = "{$kegiatan['jam_mulai']}–{$kegiatan['jam_selesai']}";
    $label = ucfirst($jenis).($kegiatan['jenis'] === 'perubahan_sementara' ? ', dipindahkan sementara' : '');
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
        isset($kegiatan['pertemuan_id']) => ['teks' => 'Pindahkan pertemuan', 'url' => route('mahasiswa.pj.pertemuan.pindah', $kegiatan['pertemuan_id'])],
        isset($kegiatan['jadwal_id']) => ['teks' => 'Ubah jadwal tetap', 'url' => route('admin.jadwal.edit', $kegiatan['jadwal_id'])],
        isset($kegiatan['peminjaman_id']) => ['teks' => 'Buka peminjaman', 'url' => route(auth()->user()->role.'.peminjaman.index', ['buka' => $kegiatan['peminjaman_id']])],
        default => null,
    };
    $kembalikan = isset($kegiatan['pertemuan_id']) && $kegiatan['jenis'] === 'perubahan_sementara'
        ? route('mahasiswa.pj.pertemuan.kembalikan', $kegiatan['pertemuan_id'])
        : null;
@endphp

<button
    type="button"
    data-kegiatan="{{ json_encode(['judul' => $judul, 'jenis' => $label, 'rincian' => $rincian, 'tautan' => $tautan, 'kembalikan' => $kembalikan], JSON_UNESCAPED_UNICODE) }}"
    aria-label="{{ $judul }}, {{ $label }}, {{ $kegiatan['tanggal_label'] }}, {{ $jam }}, {{ $kegiatan['ruangan'] }}"
    aria-haspopup="dialog"
    {{ $attributes }}
>{{ $slot }}</button>
