<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    private const RELASI = ['ruangan:id,kode,nama,jenis', 'verifikasiSurat'];

    public function __construct(
        private readonly TransaksiPeminjamanService $transaksi,
        private readonly KetersediaanService $ketersediaan,
    ) {}

    public function milik(User $mahasiswa, bool $riwayat): LengthAwarePaginator
    {
        $urutan = $riwayat ? 'desc' : 'asc';

        return Peminjaman::query()
            ->where('pemohon_id', $mahasiswa->id)
            ->when($riwayat,
                fn (Builder $query) => $query->whereNot(fn (Builder $query) => $query->akanDatang()),
                fn (Builder $query) => $query->akanDatang())
            ->with(self::RELASI)
            ->orderBy('tanggal', $urutan)
            ->orderBy('jam_mulai', $urutan)
            ->orderBy('id', $urutan)
            ->paginate(10)
            ->withQueryString();
    }

    public function detailMilik(User $mahasiswa, int $id): ?Peminjaman
    {
        return Peminjaman::query()->where('pemohon_id', $mahasiswa->id)->with(self::RELASI)->find($id);
    }

    public function pilihanRuangan(): Collection
    {
        return Ruangan::query()
            ->where('is_aktif', true)
            ->orderBy('jenis')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'jenis', 'kapasitas', 'is_aktif']);
    }

    public function pratinjau(array $data, User $mahasiswa): array
    {
        $ruangans = $this->pilihanRuangan();
        $peminjaman = $this->isian($data, $mahasiswa->id);
        $ruangan = $ruangans->find($peminjaman->ruangan_id);
        $masalah = $ruangan ? $this->masalahPengajuan($peminjaman, $ruangan) : [];

        return [
            'boleh' => $ruangan && $masalah === [],
            'pesan' => match (true) {
                ! $ruangan => 'Pilih ruangan yang ingin dipinjam.',
                $masalah !== [] => Arr::first($masalah),
                default => "{$ruangan->nama_singkat} kosong pada jam itu.",
            },
            'catatan' => $ruangan && $masalah === [] && $this->adaPesaing($peminjaman)
                ? 'Ada pengajuan lain yang juga menunggu. Admin Prodi yang menentukan.'
                : '',
            'waktu' => $peminjaman->waktu_lengkap,
            'status' => $this->ketersediaan->status($ruangans, $peminjaman->tanggal, $peminjaman->jam_mulai, $peminjaman->jam_selesai),
        ];
    }

    public function ajukan(array $data): Peminjaman
    {
        return DB::transaction(function () use ($data) {
            $mahasiswaId = $this->transaksi->kunciPelaku(User::ROLE_MAHASISWA);
            $ruangan = $this->transaksi->kunciRuangan((int) $data['ruangan_id']);
            $peminjaman = $this->isian($data, $mahasiswaId);

            $masalah = $this->masalahPengajuan($peminjaman, $ruangan);
            if ($masalah !== []) {
                throw ValidationException::withMessages($masalah);
            }

            abort_unless($peminjaman->save(), 500);
            $this->transaksi->catatLog($mahasiswaId, 'peminjaman.diajukan', $peminjaman, null, 'menunggu');

            return $peminjaman;
        });
    }

    public function batalkan(int $id): void
    {
        $this->transaksi->proses($id, User::ROLE_MAHASISWA, function (Peminjaman $peminjaman, int $mahasiswaId) {
            abort_unless($peminjaman->pemohon_id === $mahasiswaId, 403);
            abort_unless(in_array($peminjaman->status, Peminjaman::STATUS_BERJALAN, true), 409, "Peminjaman ini sudah {$peminjaman->status}.");
            abort_unless($peminjaman->bisa_dibatalkan, 409, 'Jam mulai sudah tiba, jadi peminjaman ini tidak bisa dibatalkan lagi.');

            $this->transaksi->ubahStatus($peminjaman, 'dibatalkan', $mahasiswaId, [
                'dibatalkan_oleh' => $mahasiswaId,
                'dibatalkan_pada' => now(),
            ]);
        });
    }

    public function selesaikanYangBerakhir(): int
    {
        return Peminjaman::query()
            ->where('status', 'disetujui')
            ->whereNot(fn (Builder $query) => $query->belumLewat('jam_selesai'))
            ->orderBy('id')
            ->pluck('id')
            ->filter(fn (int $id) => $this->transaksi->proses($id, null, function (Peminjaman $peminjaman) {
                if ($peminjaman->status !== 'disetujui') {
                    return false;
                }

                $this->transaksi->ubahStatus($peminjaman, 'selesai', null);

                return true;
            }))
            ->count();
    }

    private function isian(array $data, int $mahasiswaId): Peminjaman
    {
        return new Peminjaman([
            'pemohon_id' => $mahasiswaId,
            'ruangan_id' => isset($data['ruangan_id']) ? (int) $data['ruangan_id'] : null,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'keperluan' => $data['keperluan'] ?? null,
            'status' => 'menunggu',
        ]);
    }

    private function masalahPengajuan(Peminjaman $peminjaman, Ruangan $ruangan): array
    {
        if ($peminjaman->mulai_pada->lt(now()->startOfMinute())) {
            return ['jam_mulai' => KetersediaanService::JAM_LEWAT];
        }

        return $this->transaksi->masalah($peminjaman, $ruangan) ?: ($this->sudahDiajukan($peminjaman)
            ? ['ruangan_id' => "Kamu sudah mengajukan {$ruangan->nama_singkat} pada jam itu."]
            : []);
    }

    private function sudahDiajukan(Peminjaman $peminjaman): bool
    {
        return $this->transaksi->menungguBeririsan($peminjaman)->where('pemohon_id', $peminjaman->pemohon_id)->exists();
    }

    private function adaPesaing(Peminjaman $peminjaman): bool
    {
        return $this->transaksi->menungguBeririsan($peminjaman)->where('pemohon_id', '!=', $peminjaman->pemohon_id)->exists();
    }
}
