<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use App\Notifications\StatusPeminjaman;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransaksiPeminjamanService
{
    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly BentrokService $bentrok,
    ) {}

    public function masalah(Peminjaman $peminjaman, Ruangan $ruangan): array
    {
        $pelanggaran = $this->aturan->pelanggaran($ruangan, $peminjaman->tanggal->dayOfWeekIso, $peminjaman->jam_mulai, $peminjaman->jam_selesai);
        if ($pelanggaran !== []) {
            $kolom = array_key_first($pelanggaran);

            return [$kolom === 'hari' ? 'tanggal' : $kolom => $pelanggaran[$kolom]];
        }

        $bentrok = $this->bentrok->cari($ruangan->id, [$peminjaman->tanggal->toDateString()], $peminjaman->jam_mulai, $peminjaman->jam_selesai)->first();

        return $bentrok ? ['ruangan_id' => $this->pesanBentrok($ruangan, $bentrok)] : [];
    }

    public function menungguBeririsan(Peminjaman $peminjaman): Builder
    {
        return Peminjaman::query()
            ->where('status', 'menunggu')
            ->where('ruangan_id', $peminjaman->ruangan_id)
            ->whereDate('tanggal', $peminjaman->tanggal->toDateString())
            ->where('jam_mulai', '<', $peminjaman->jam_selesai)
            ->where('jam_selesai', '>', $peminjaman->jam_mulai);
    }

    public function proses(int $id, ?string $peran, Closure $aksi): mixed
    {
        $ruanganId = Peminjaman::query()->findOrFail($id)->ruangan_id;

        return DB::transaction(function () use ($id, $ruanganId, $peran, $aksi) {
            $pelakuId = $peran ? $this->kunciPelaku($peran) : null;
            $ruangan = $this->kunciRuangan($ruanganId);
            $peminjaman = Peminjaman::query()->lockForUpdate()->findOrFail($id)->setRelation('ruangan', $ruangan);

            return $aksi($peminjaman, $pelakuId);
        });
    }

    public function ubahStatus(Peminjaman $peminjaman, string $status, ?int $pelakuId, array $kolom = [], ?string $alasan = null): void
    {
        $statusLama = $peminjaman->status;
        abort_unless($peminjaman->fill(['status' => $status, ...$kolom])->save(), 500);
        $this->catatLog($pelakuId, "peminjaman.{$status}", $peminjaman, $statusLama, $status, $alasan);

        if ($pelakuId !== null && $pelakuId !== $peminjaman->pemohon_id) {
            DB::afterCommit(fn () => rescue(fn () => $peminjaman->pemohon->notify(new StatusPeminjaman($peminjaman, $alasan))));
        }
    }

    public function kunciPelaku(string $peran): int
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

    public function kunciRuangan(int $id): Ruangan
    {
        return Ruangan::query()->lockForUpdate()->findOrFail($id);
    }

    public function catatLog(?int $pelakuId, string $tindakan, Peminjaman $peminjaman, ?string $statusLama, string $statusBaru, ?string $alasan = null): void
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
            'status_sesudah' => $statusBaru,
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

    public function pesanBentrok(Ruangan $ruangan, array $bentrok): string
    {
        $jam = str_replace(':', '.', "{$bentrok['jam_mulai']}–{$bentrok['jam_selesai']}");

        return match (true) {
            $bentrok['jenis'] === 'peminjaman' => "{$ruangan->nama_singkat} sudah dipinjam pukul {$jam}.",
            $bentrok['penyebab'] === 'kelas' => "Kelas ini sudah punya {$bentrok['keterangan']} pukul {$jam} di {$bentrok['ruangan']}.",
            default => "{$ruangan->nama_singkat} terisi {$bentrok['keterangan']}, {$jam}.",
        };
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
