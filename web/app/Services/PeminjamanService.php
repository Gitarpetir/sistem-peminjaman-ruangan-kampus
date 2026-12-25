<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PeminjamanService
{
    private const RELASI = ['ruangan:id,kode,nama,jenis', 'pembatal:id,role'];

    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly BentrokService $bentrok,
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
            $mahasiswaId = $this->kunciPelaku(User::ROLE_MAHASISWA);
            $ruangan = $this->kunciRuangan((int) $data['ruangan_id']);
            $peminjaman = $this->isian($data, $mahasiswaId);

            $masalah = $this->masalahPengajuan($peminjaman, $ruangan);
            if ($masalah !== []) {
                throw ValidationException::withMessages($masalah);
            }

            abort_unless($peminjaman->save(), 500);
            $this->catatLog($mahasiswaId, 'peminjaman.diajukan', $peminjaman, null);

            return $peminjaman;
        });
    }

    public function batalkan(int $id): void
    {
        $this->proses($id, User::ROLE_MAHASISWA, function (Peminjaman $peminjaman, int $mahasiswaId) {
            abort_unless($peminjaman->pemohon_id === $mahasiswaId, 403);
            abort_unless(in_array($peminjaman->status, Peminjaman::STATUS_BERJALAN, true), 409, "Peminjaman ini sudah {$peminjaman->status}.");
            abort_unless($peminjaman->bisa_dibatalkan, 409, 'Jam mulai sudah tiba, jadi peminjaman ini tidak bisa dibatalkan lagi.');

            $this->ubahStatus($peminjaman, 'dibatalkan', $mahasiswaId, [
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
            ->filter(fn (int $id) => $this->proses($id, null, function (Peminjaman $peminjaman) {
                if ($peminjaman->status !== 'disetujui') {
                    return false;
                }

                $this->ubahStatus($peminjaman, 'selesai', null);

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
        return $this->masalah($peminjaman, $ruangan) ?: ($this->sudahDiajukan($peminjaman)
            ? ['ruangan_id' => "Kamu sudah mengajukan {$ruangan->nama_singkat} pada jam itu."]
            : []);
    }

    private function masalah(Peminjaman $peminjaman, Ruangan $ruangan): array
    {
        if ($peminjaman->mulai_pada->lt(now()->startOfMinute())) {
            return ['jam_mulai' => KetersediaanService::JAM_LEWAT];
        }

        $pelanggaran = $this->aturan->pelanggaran($ruangan, $peminjaman->tanggal->dayOfWeekIso, $peminjaman->jam_mulai, $peminjaman->jam_selesai);
        if ($pelanggaran !== []) {
            $kolom = array_key_first($pelanggaran);

            return [$kolom === 'hari' ? 'tanggal' : $kolom => $pelanggaran[$kolom]];
        }

        $bentrok = $this->bentrok->cari($ruangan->id, [$peminjaman->tanggal->toDateString()], $peminjaman->jam_mulai, $peminjaman->jam_selesai)->first();

        return $bentrok ? ['ruangan_id' => $this->pesanBentrok($ruangan, $bentrok)] : [];
    }

    private function pesanBentrok(Ruangan $ruangan, array $bentrok): string
    {
        $jam = str_replace(':', '.', "{$bentrok['jam_mulai']}–{$bentrok['jam_selesai']}");

        return $bentrok['jenis'] === 'peminjaman'
            ? "{$ruangan->nama_singkat} sudah dipinjam pukul {$jam}."
            : "{$ruangan->nama_singkat} terisi {$bentrok['keterangan']}, {$jam}.";
    }

    private function sudahDiajukan(Peminjaman $peminjaman): bool
    {
        return $this->menungguBeririsan($peminjaman)->where('pemohon_id', $peminjaman->pemohon_id)->exists();
    }

    private function adaPesaing(Peminjaman $peminjaman): bool
    {
        return $this->menungguBeririsan($peminjaman)->where('pemohon_id', '!=', $peminjaman->pemohon_id)->exists();
    }

    private function menungguBeririsan(Peminjaman $peminjaman): Builder
    {
        return Peminjaman::query()
            ->where('status', 'menunggu')
            ->where('ruangan_id', $peminjaman->ruangan_id)
            ->whereDate('tanggal', $peminjaman->tanggal->toDateString())
            ->where('jam_mulai', '<', $peminjaman->jam_selesai)
            ->where('jam_selesai', '>', $peminjaman->jam_mulai);
    }

    private function proses(int $id, ?string $peran, Closure $aksi): mixed
    {
        $ruanganId = Peminjaman::query()->findOrFail($id)->ruangan_id;

        return DB::transaction(function () use ($id, $ruanganId, $peran, $aksi) {
            $pelakuId = $peran ? $this->kunciPelaku($peran) : null;
            $ruangan = $this->kunciRuangan($ruanganId);
            $peminjaman = Peminjaman::query()->lockForUpdate()->findOrFail($id)->setRelation('ruangan', $ruangan);

            return $aksi($peminjaman, $pelakuId);
        });
    }

    private function ubahStatus(Peminjaman $peminjaman, string $status, ?int $pelakuId, array $kolom = [], ?string $alasan = null): void
    {
        $statusLama = $peminjaman->status;
        abort_unless($peminjaman->fill(['status' => $status, ...$kolom])->save(), 500);
        $this->catatLog($pelakuId, "peminjaman.{$status}", $peminjaman, $statusLama, $alasan);
    }

    private function kunciRuangan(int $id): Ruangan
    {
        return Ruangan::query()->lockForUpdate()->findOrFail($id);
    }

    private function kunciPelaku(string $peran): int
    {
        $id = User::query()
            ->whereKey(Auth::id())
            ->where('role', $peran)
            ->where('is_active', true)
            ->sharedLock()
            ->value('id');
        abort_unless($id, 403);

        return $id;
    }

    private function catatLog(?int $pelakuId, string $tindakan, Peminjaman $peminjaman, ?string $statusLama, ?string $alasan = null): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(Peminjaman::class),
            'subjek_id' => $peminjaman->id,
            'pengguna_terkait_id' => $peminjaman->pemohon_id,
            'ruangan_id' => $peminjaman->ruangan_id,
            'semester_id' => $this->semesterPada($peminjaman),
            'status_sebelum' => $statusLama,
            'status_sesudah' => $peminjaman->status,
            'alasan' => $alasan,
            'data' => [
                'tanggal' => $peminjaman->tanggal->toDateString(),
                'jam_mulai' => $peminjaman->jam_mulai,
                'jam_selesai' => $peminjaman->jam_selesai,
            ],
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas peminjaman gagal.');
        }
    }

    private function semesterPada(Peminjaman $peminjaman): ?int
    {
        return Semester::query()
            ->whereDate('tanggal_mulai', '<=', $peminjaman->tanggal)
            ->whereDate('tanggal_selesai', '>=', $peminjaman->tanggal)
            ->orderByDesc('aktif')
            ->value('id');
    }
}
