<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class PersetujuanPeminjamanService
{
    private const RELASI = [
        'ruangan:id,kode,nama,jenis,is_aktif',
        'pemohon:id,username,name',
        'pemutus:id,name',
        'pembatal:id,name',
        'verifikasiSurat.pemeriksa:id,name',
    ];

    public function __construct(private readonly TransaksiPeminjamanService $transaksi) {}

    public function daftar(array $filter): LengthAwarePaginator
    {
        $hariIni = today('Asia/Makassar')->toDateString();
        $perluDiputuskan = "status = 'menunggu' AND tanggal >= ?";

        return Peminjaman::query()
            ->with(self::RELASI)
            ->when($filter['status'] ?? null, fn (Builder $query, string $status) => $query->statusKini($status))
            ->when($filter['ruangan_id'] ?? null, fn (Builder $query, $id) => $query->where('ruangan_id', $id))
            ->when(filled($filter['q'] ?? null), fn (Builder $query) => $this->cari($query, $filter['q']))
            ->orderByRaw("CASE WHEN {$perluDiputuskan} THEN 0 ELSE 1 END", [$hariIni])
            ->orderByRaw("CASE WHEN {$perluDiputuskan} THEN tanggal END", [$hariIni])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->paginate(10)
            ->appends($filter);
    }

    public function detail(int $id): ?Peminjaman
    {
        return Peminjaman::query()->with(self::RELASI)->find($id);
    }

    public function antrean(int $jumlah): Collection
    {
        return $this->menunggu()->with(self::RELASI)->orderBy('created_at')->orderBy('id')->limit($jumlah)->get();
    }

    public function jumlahMenunggu(): int
    {
        return $this->menunggu()->count();
    }

    public function pilihanRuangan(): Collection
    {
        return Ruangan::query()->orderBy('jenis')->orderBy('nama')->get(['id', 'nama']);
    }

    public function halangan(Peminjaman $peminjaman): ?string
    {
        return match (true) {
            $peminjaman->status !== 'menunggu' => null,
            $peminjaman->sudah_berakhir => 'Waktunya sudah lewat.',
            default => Arr::first($this->transaksi->masalah($peminjaman, $peminjaman->ruangan)),
        };
    }

    public function pesaing(Peminjaman $peminjaman): Collection
    {
        return $peminjaman->status === 'menunggu'
            ? $this->transaksi->menungguBeririsan($peminjaman)->whereKeyNot($peminjaman->id)->with('pemohon:id,name')->orderBy('id')->get()
            : new Collection;
    }

    public function setujui(int $id, bool $bersurat): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (Peminjaman $peminjaman, int $adminId) use ($bersurat) {
            $this->pastikanMenunggu($peminjaman);
            abort_unless($peminjaman->pemohon->is_active, 409, 'Akun pemohon sudah nonaktif, jadi pengajuan ini tidak bisa disetujui.');
            $halangan = $this->halangan($peminjaman);
            abort_if($halangan !== null, 409, "Pengajuan belum bisa disetujui. {$halangan}");

            $this->putuskan($peminjaman, 'disetujui', $adminId);
            if ($bersurat) {
                $this->simpanSurat($peminjaman, true, $adminId);
            }
        });
    }

    public function tolak(int $id, string $alasan): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (Peminjaman $peminjaman, int $adminId) use ($alasan) {
            $this->pastikanMenunggu($peminjaman);
            $this->putuskan($peminjaman, 'ditolak', $adminId, $alasan);
        });
    }

    public function batalkan(int $id, string $alasan): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (Peminjaman $peminjaman, int $adminId) use ($alasan) {
            $this->pastikanMasihDipesan($peminjaman);
            $this->transaksi->ubahStatus($peminjaman, 'dibatalkan', $adminId, [
                'dibatalkan_oleh' => $adminId,
                'dibatalkan_pada' => now(),
                'alasan_keputusan' => $alasan,
            ], $alasan);
        });
    }

    public function tandaiSurat(int $id, bool $terverifikasi): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (Peminjaman $peminjaman, int $adminId) use ($terverifikasi) {
            $this->pastikanMasihDipesan($peminjaman);
            if ($peminjaman->bersurat !== $terverifikasi) {
                $this->simpanSurat($peminjaman, $terverifikasi, $adminId);
            }
        });
    }

    private function menunggu(): Builder
    {
        return Peminjaman::query()->where('status', 'menunggu')->belumLewat('jam_selesai');
    }

    private function cari(Builder $query, string $kataKunci): void
    {
        $pola = '%'.strtr($kataKunci, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("keperluan LIKE ? ESCAPE '!'", [$pola])
            ->orWhereHas('pemohon', fn (Builder $pemohon) => $pemohon
                ->whereRaw("(name LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')", [$pola, $pola])));
    }

    private function pastikanMenunggu(Peminjaman $peminjaman): void
    {
        abort_unless($peminjaman->status === 'menunggu', 409, "Pengajuan ini sudah {$peminjaman->status}.");
    }

    private function pastikanMasihDipesan(Peminjaman $peminjaman): void
    {
        abort_unless($peminjaman->status_kini === 'disetujui', 409, "Peminjaman ini berstatus {$peminjaman->status_kini}, jadi tidak bisa diubah lagi.");
    }

    private function putuskan(Peminjaman $peminjaman, string $status, int $adminId, ?string $alasan = null): void
    {
        $this->transaksi->ubahStatus($peminjaman, $status, $adminId, [
            'diputuskan_oleh' => $adminId,
            'diputuskan_pada' => now(),
            'alasan_keputusan' => $alasan,
        ], $alasan);
    }

    private function simpanSurat(Peminjaman $peminjaman, bool $terverifikasi, int $adminId): void
    {
        $statusLama = $peminjaman->verifikasiSurat?->status;
        $status = $terverifikasi ? 'terverifikasi' : 'tidak_valid';

        $peminjaman->verifikasiSurat()->updateOrCreate([], [
            'status' => $status,
            'diperiksa_oleh' => $adminId,
            'diperiksa_pada' => now(),
        ]);
        $this->transaksi->catatLog($adminId, $terverifikasi ? 'surat.diverifikasi' : 'surat.dicabut', $peminjaman, $statusLama, $status);
    }
}
