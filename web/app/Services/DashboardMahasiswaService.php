<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardMahasiswaService
{
    private const HARI_KE_DEPAN = 14;

    private const JUMLAH_TERBARU = 5;

    public function __construct(
        private readonly KalenderService $kalender,
        private readonly AksesPjService $aksesPj,
    ) {}

    public function ringkasan(User $mahasiswa): array
    {
        $kelasIds = $this->aksesPj->kelasDipegang();
        $hariIni = today('Asia/Makassar');

        return [
            'stats' => $this->statistik($mahasiswa),
            'jadwalHariIni' => $this->kalender->kegiatan($hariIni, $hariIni, $mahasiswa)->map($this->barisJadwal(...)),
            'jadwalTerdekat' => $this->jadwalTerdekat($mahasiswa, $kelasIds !== []),
            'pengajuanTerbaru' => $this->pengajuanTerbaru($mahasiswa),
            'kelasPj' => $this->kelasPj($kelasIds),
            'notifications' => $mahasiswa->notifications()->limit(self::JUMLAH_TERBARU)->get(),
            'unreadCount' => $mahasiswa->unreadNotifications()->count(),
        ];
    }

    private function statistik(User $mahasiswa): array
    {
        $jumlah = Peminjaman::query()
            ->where('pemohon_id', $mahasiswa->id)
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as jumlah')
            ->pluck('jumlah', 'status');

        return [
            'total_ruangan' => Ruangan::query()->where('is_aktif', true)->count(),
            'menunggu' => (int) $jumlah->get('menunggu', 0),
            'disetujui' => (int) $jumlah->get('disetujui', 0),
            'ditolak' => (int) $jumlah->get('ditolak', 0),
        ];
    }

    private function jadwalTerdekat(User $mahasiswa, bool $pjAktif): Collection
    {
        $sekarang = now('Asia/Makassar');
        $batas = $sekarang->copy()->addDays(self::HARI_KE_DEPAN);
        $pinjamanSaya = $this->kalender
            ->kegiatan($sekarang, $batas, $mahasiswa, ['jenis' => 'peminjaman'])
            ->where('can_view_borrower', true);
        $kelasSaya = $pjAktif
            ? $this->kalender->kegiatan($sekarang, $batas, $mahasiswa, ['mata_kuliah_saya' => true])
            : collect();

        return $kelasSaya
            ->concat($pinjamanSaya)
            ->filter(fn (array $kegiatan) => "{$kegiatan['tanggal']} {$kegiatan['jam_selesai']}" > $sekarang->format('Y-m-d H.i'))
            ->sortBy(['tanggal', 'jam_mulai'])
            ->take(self::JUMLAH_TERBARU)
            ->values()
            ->map($this->barisJadwal(...));
    }

    private function pengajuanTerbaru(User $mahasiswa): Collection
    {
        return Peminjaman::query()
            ->where('pemohon_id', $mahasiswa->id)
            ->with('ruangan:id,nama')
            ->latest('id')
            ->limit(self::JUMLAH_TERBARU)
            ->get()
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => [
                'id' => $peminjaman->id,
                'ruangan' => $peminjaman->ruangan->nama,
                'tanggal' => $peminjaman->tanggal->locale('id')->translatedFormat('l, d F Y'),
                'jam' => $this->jam($peminjaman->jam_mulai).'–'.$this->jam($peminjaman->jam_selesai),
                'status' => $peminjaman->status,
            ]);
    }

    private function kelasPj(array $kelasIds): Collection
    {
        return Kelas::query()
            ->with('mataKuliah:id,kode,nama')
            ->whereKey($kelasIds)
            ->get()
            ->toBase()
            ->map(fn (Kelas $kelas) => [
                'id' => $kelas->id,
                'kelas' => $kelas->nama,
                'kode' => $kelas->mataKuliah->kode,
                'mata_kuliah' => $kelas->mataKuliah->nama,
            ])
            ->sortBy(['mata_kuliah', 'kelas'])
            ->values();
    }

    private function barisJadwal(array $kegiatan): array
    {
        return [
            'jenis' => $kegiatan['jenis'],
            'tanggal' => $kegiatan['tanggal'],
            'tanggal_label' => $kegiatan['tanggal_label'],
            'jam' => "{$kegiatan['jam_mulai']}–{$kegiatan['jam_selesai']}",
            'ruangan' => $kegiatan['ruangan'],
            'keterangan' => $kegiatan['judul'] ?? "{$kegiatan['mata_kuliah']} ({$kegiatan['kelas']})",
        ];
    }

    private function jam(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }
}
