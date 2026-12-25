<?php

namespace App\Services;

use App\Models\PengajuanJadwalPermanen;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class PersetujuanPermanenService
{
    private const RELASI = [
        'jadwal.kelas.semester',
        'jadwal.mataKuliah:id,kode,nama,sks',
        'jadwal.ruangan:id,kode,nama,jenis,is_aktif',
        'ruanganBaru',
        'pengaju:id,username,name',
        'pemutus:id,name',
    ];

    public function __construct(private readonly TransaksiPermanenService $transaksi) {}

    public function daftar(array $filter): LengthAwarePaginator
    {
        return PengajuanJadwalPermanen::query()
            ->with(self::RELASI)
            ->when($filter['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(filled($filter['q'] ?? null), fn (Builder $query) => $this->cari($query, $filter['q']))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN tanggal_efektif END")
            ->latest('id')
            ->paginate(10)
            ->appends($filter);
    }

    public function antrean(int $jumlah): Collection
    {
        return $this->menunggu()->with(self::RELASI)->orderBy('created_at')->orderBy('id')->limit($jumlah)->get();
    }

    public function jumlahMenunggu(): int
    {
        return $this->menunggu()->count();
    }

    public function periksa(PengajuanJadwalPermanen $pengajuan): array
    {
        return $this->transaksi->periksa($pengajuan->jadwal, $this->transaksi->calonDari($pengajuan), $pengajuan->ruanganBaru);
    }

    public function setujui(int $id): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (PengajuanJadwalPermanen $pengajuan, int $adminId) {
            $this->pastikanMenunggu($pengajuan);
            abort_unless($pengajuan->pengaju->is_active, 409, 'Akun PJ sudah nonaktif, jadi usulan ini tidak bisa disetujui.');
            $halangan = Arr::first($this->periksa($pengajuan)['masalah']);
            abort_if($halangan !== null, 409, "Usulan belum bisa disetujui. {$halangan}");

            $baru = $this->transaksi->calonDari($pengajuan)->fill(['dibuat_oleh' => $adminId]);
            $this->transaksi->terapkan($pengajuan->jadwal, $baru);
            $this->putuskan($pengajuan, 'disetujui', $adminId, ['jadwal_baru_id' => $baru->id]);
        });
    }

    public function tolak(int $id, string $alasan): void
    {
        $this->transaksi->proses($id, User::ROLE_ADMIN, function (PengajuanJadwalPermanen $pengajuan, int $adminId) use ($alasan) {
            $this->pastikanMenunggu($pengajuan);
            $this->putuskan($pengajuan, 'ditolak', $adminId, ['alasan_keputusan' => $alasan], $alasan);
        });
    }

    private function menunggu(): Builder
    {
        return PengajuanJadwalPermanen::query()->where('status', 'menunggu');
    }

    private function cari(Builder $query, string $kataKunci): void
    {
        $pola = '%'.strtr($kataKunci, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $query) => $query
            ->whereHas('pengaju', fn (Builder $pengaju) => $pengaju
                ->whereRaw("(name LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')", [$pola, $pola]))
            ->orWhereHas('jadwal.mataKuliah', fn (Builder $mataKuliah) => $mataKuliah->whereRaw("nama LIKE ? ESCAPE '!'", [$pola]))
            ->orWhereHas('jadwal.kelas', fn (Builder $kelas) => $kelas->whereRaw("nama LIKE ? ESCAPE '!'", [$pola])));
    }

    private function pastikanMenunggu(PengajuanJadwalPermanen $pengajuan): void
    {
        abort_unless($pengajuan->status === 'menunggu', 409, "Usulan ini sudah {$pengajuan->status}.");
    }

    private function putuskan(PengajuanJadwalPermanen $pengajuan, string $status, int $adminId, array $kolom, ?string $alasan = null): void
    {
        $this->transaksi->ubahStatus($pengajuan, $status, $adminId, [
            'diputuskan_oleh' => $adminId,
            'diputuskan_pada' => now(),
            ...$kolom,
        ], $alasan);
    }
}
