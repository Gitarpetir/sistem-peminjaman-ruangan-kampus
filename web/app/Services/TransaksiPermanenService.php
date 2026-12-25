<?php

namespace App\Services;

use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\PengajuanJadwalPermanen;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Notifications\StatusPerubahanPermanen;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransaksiPermanenService
{
    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly RangkaianPertemuanService $rangkaian,
        private readonly TransaksiPeminjamanService $transaksi,
    ) {}

    public function kunci(string $peran, JadwalUtama $jadwal, int $ruanganId, Closure $aksi): mixed
    {
        return DB::transaction(function () use ($peran, $jadwal, $ruanganId, $aksi) {
            $pelakuId = $this->transaksi->kunciPelaku($peran);
            Semester::query()->whereKey($jadwal->kelas->semester_id)->sharedLock()->firstOrFail();
            Kelas::query()->whereKey($jadwal->kelas_id)->lockForUpdate()->firstOrFail();

            return $aksi($this->transaksi->kunciRuangan($ruanganId), $pelakuId);
        });
    }

    public function proses(int $id, string $peran, Closure $aksi): mixed
    {
        $pengajuan = PengajuanJadwalPermanen::query()->with('jadwal.kelas')->findOrFail($id);

        return $this->kunci($peran, $pengajuan->jadwal, $pengajuan->ruangan_baru_id, function (Ruangan $ruangan, int $pelakuId) use ($id, $aksi) {
            $pengajuan = PengajuanJadwalPermanen::query()->lockForUpdate()->findOrFail($id);
            $pengajuan->load('jadwal.kelas.semester', 'jadwal.mataKuliah')->setRelation('ruanganBaru', $ruangan);

            return $aksi($pengajuan, $pelakuId);
        });
    }

    public function calon(JadwalUtama $lama, array $isian): JadwalUtama
    {
        return $lama->replicate()->fill([
            'ruangan_id' => $isian['ruangan_id'],
            'hari' => $isian['hari'],
            'jam_mulai' => $isian['jam_mulai'],
            'jam_selesai' => $isian['jam_selesai'],
            'berlaku_mulai' => max($isian['tanggal_efektif'], today('Asia/Makassar')->toDateString()),
            'berlaku_sampai' => $lama->kelas->semester->tanggal_selesai,
            'menggantikan_id' => $lama->id,
        ])->unsetRelation('ruangan');
    }

    public function calonDari(PengajuanJadwalPermanen $pengajuan): JadwalUtama
    {
        return $this->calon($pengajuan->jadwal, [
            'ruangan_id' => $pengajuan->ruangan_baru_id,
            'hari' => $pengajuan->hari_baru,
            'jam_mulai' => $pengajuan->jam_mulai_baru,
            'jam_selesai' => $pengajuan->jam_selesai_baru,
            'tanggal_efektif' => $pengajuan->tanggal_efektif->toDateString(),
        ]);
    }

    public function periksa(JadwalUtama $lama, JadwalUtama $calon, ?Ruangan $ruangan): array
    {
        $hasil = $this->rangkaian->periksaPengganti($lama, $calon, $lama->kelas->semester);

        return [...$hasil, 'masalah' => $ruangan ? $this->masalah($lama, $calon, $ruangan, $hasil) : ['ruangan_id' => 'Pilih ruangan barunya.']];
    }

    public function sama(JadwalUtama $lama, JadwalUtama $calon): bool
    {
        $kolom = ['ruangan_id', 'hari', 'jam_mulai', 'jam_selesai'];

        return $lama->only($kolom) === $calon->only($kolom);
    }

    public function terapkan(JadwalUtama $lama, JadwalUtama $baru): void
    {
        abort_unless($baru->save(), 500);
        abort_unless($lama->update(['berlaku_sampai' => $baru->berlaku_mulai->copy()->subDay()]), 500);
        $this->rangkaian->gantikan($lama, $baru, $lama->kelas->semester);
    }

    public function batalkanMilikPj(int $mahasiswaId, int $kelasId, int $pelakuId, string $alasan): void
    {
        PengajuanJadwalPermanen::query()
            ->where('status', 'menunggu')
            ->where('diajukan_oleh', $mahasiswaId)
            ->whereHas('jadwal', fn ($jadwal) => $jadwal->where('kelas_id', $kelasId))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->each(fn (PengajuanJadwalPermanen $pengajuan) => $this->ubahStatus($pengajuan, 'dibatalkan', $pelakuId, ['alasan_keputusan' => $alasan], $alasan));
    }

    public function ubahStatus(PengajuanJadwalPermanen $pengajuan, string $status, int $pelakuId, array $kolom = [], ?string $alasan = null): void
    {
        $statusLama = $pengajuan->status;
        abort_unless($pengajuan->fill(['status' => $status, ...$kolom])->save(), 500);
        $this->catatLog($pengajuan, $pelakuId, $statusLama, $alasan);

        if ($pelakuId !== $pengajuan->diajukan_oleh) {
            DB::afterCommit(fn () => rescue(fn () => $pengajuan->pengaju->notify(new StatusPerubahanPermanen($pengajuan))));
        }
    }

    public function catatLog(PengajuanJadwalPermanen $pengajuan, int $pelakuId, ?string $statusLama, ?string $alasan = null): void
    {
        $jadwal = $pengajuan->jadwal;
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $statusLama === null ? 'jadwal_permanen.diajukan' : "jadwal_permanen.{$pengajuan->status}",
            'subjek_type' => Relation::getMorphAlias(PengajuanJadwalPermanen::class),
            'subjek_id' => $pengajuan->id,
            'pengguna_terkait_id' => $pengajuan->diajukan_oleh,
            'ruangan_id' => $pengajuan->ruangan_baru_id,
            'semester_id' => $jadwal->kelas->semester_id,
            'status_sebelum' => $statusLama,
            'status_sesudah' => $pengajuan->status,
            'alasan' => $alasan,
            'data' => [
                'kelas_id' => $jadwal->kelas_id,
                'kelas' => $jadwal->kelas->nama,
                'mata_kuliah' => $jadwal->mataKuliah->nama,
                'jenis_kegiatan' => $jadwal->jenis_kegiatan,
                'sebelum' => $jadwal->waktu_rutin,
                'sesudah' => $pengajuan->usulan->waktu_rutin,
                'tanggal_efektif' => $pengajuan->tanggal_efektif->toDateString(),
                'jadwal_id' => $pengajuan->jadwal_id,
                'jadwal_baru_id' => $pengajuan->jadwal_baru_id,
            ],
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan perubahan jadwal permanen gagal.');
        }
    }

    private function masalah(JadwalUtama $lama, JadwalUtama $calon, Ruangan $ruangan, array $hasil): array
    {
        $semester = $lama->kelas->semester;
        $pelanggaran = $this->aturan->pelanggaran($ruangan, $calon->hari, $calon->jam_mulai, $calon->jam_selesai);

        return match (true) {
            $this->sama($lama, $calon) => ['ruangan_id' => 'Pilih ruangan, hari, atau jam yang berbeda dari jadwal sekarang.'],
            $calon->berlaku_mulai->lt($semester->tanggal_mulai),
            $calon->berlaku_mulai->gt($semester->tanggal_selesai) => [
                'tanggal_efektif' => "Pilih tanggal antara {$this->tanggal($semester->tanggal_mulai)} dan {$this->tanggal($semester->tanggal_selesai)}.",
            ],
            $pelanggaran !== [] => array_slice($pelanggaran, 0, 1),
            $hasil['tanggal'] === [] => ['tanggal_efektif' => 'Tidak ada pertemuan yang berubah sejak tanggal itu. Pilih tanggal yang lebih awal.'],
            $hasil['bentrok']->isNotEmpty() => ['ruangan_id' => $this->pesanBentrok($ruangan, $hasil['bentrok'])],
            default => [],
        };
    }

    private function pesanBentrok(Ruangan $ruangan, Collection $bentrok): string
    {
        $pertama = $bentrok->first();
        $tanggalLain = $bentrok->pluck('tanggal')->unique()->count() - 1;

        return "{$this->tanggal(Carbon::parse($pertama['tanggal']))}: {$this->transaksi->pesanBentrok($ruangan, $pertama)}"
            .($tanggalLain ? " {$tanggalLain} tanggal lain juga bentrok." : '');
    }

    private function tanggal(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }
}
