<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Collection as Daftar;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PerpindahanService
{
    private const RELASI = ['jadwal.mataKuliah', 'jadwal.kelas.semester', 'ruangan', 'perpindahan'];

    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly BentrokService $bentrok,
        private readonly KetersediaanService $ketersediaan,
        private readonly AksesPjService $aksesPj,
        private readonly TransaksiPeminjamanService $transaksi,
    ) {}

    public function pertemuan(int $id): Pertemuan
    {
        $pertemuan = Pertemuan::query()->with(self::RELASI)->findOrFail($id);
        $this->pastikanBisaDiatur($pertemuan);

        return $pertemuan;
    }

    public function pratinjau(int $id, array $data, Daftar $ruangans): array
    {
        $pertemuan = $this->pertemuan($id);
        $rencana = $this->rencana($pertemuan, $data);
        $ruangan = $ruangans->find($rencana->ruangan_id);
        $masalah = $ruangan ? $this->masalah($pertemuan, $rencana, $ruangan) : ['ruangan_id' => 'Pilih ruangan tujuannya.'];
        $peminjaman = $masalah === [] ? $this->peminjamanTerdampak($rencana) : collect();

        return [
            'boleh' => $masalah === [],
            'belum_diubah' => $rencana->isClean(),
            'pesan' => match (true) {
                $masalah !== [] => Arr::first($masalah),
                $peminjaman->isNotEmpty() => "{$ruangan->nama_singkat} sedang dipinjam pada jam itu.",
                default => "{$ruangan->nama_singkat} kosong pada jam itu.",
            },
            'catatan' => $peminjaman->isNotEmpty() ? 'Kalau kamu lanjut, peminjamannya dibatalkan untuk kelas ini dan peminjamnya diberi tahu.' : '',
            'waktu' => $rencana->waktu_lengkap,
            'jam_selesai' => str_replace(':', '.', substr($rencana->jam_selesai, 0, 5)),
            'dialihkan' => $peminjaman->pluck('id')->implode(','),
            'status' => $this->statusRuangan($ruangans, $rencana),
        ];
    }

    public function pindahkan(int $id, array $data): Pertemuan
    {
        return $this->proses($id, (int) $data['ruangan_id'], function (Pertemuan $pertemuan, Ruangan $ruangan, int $pjId) use ($data) {
            $rencana = $this->rencana($pertemuan, $data);
            $masalah = $this->masalah($pertemuan, $rencana, $ruangan);
            if ($masalah !== []) {
                throw ValidationException::withMessages($masalah);
            }

            $peminjaman = $this->peminjamanTerdampak($rencana);
            $this->pastikanDikonfirmasi($peminjaman, $data['dialihkan'] ?? '', $ruangan);

            $perpindahan = $this->catatPerpindahan($pertemuan, $rencana, $pjId, $data['alasan']);
            $sebelum = $this->ringkasan($pertemuan);
            $this->simpanPertemuan($pertemuan, [
                ...$rencana->only(['ruangan_id', 'jam_mulai', 'jam_selesai']),
                'tanggal' => $rencana->tanggal->toDateString(),
                'dipindahkan' => true,
            ]);
            $peminjaman->each(fn (Peminjaman $item) => $this->transaksi->ubahStatus($item, 'dialihkan', $pjId, ['perpindahan_id' => $perpindahan->id]));
            $this->catatLog($pjId, 'pertemuan.dipindahkan', $pertemuan, $sebelum, $data['alasan']);

            return $pertemuan;
        });
    }

    public function kembalikan(int $id): Pertemuan
    {
        $asal = $this->pertemuan($id)->asal;
        abort_unless($asal, 409, 'Pertemuan ini sudah mengikuti jadwal asalnya.');

        return $this->proses($id, $asal->ruangan_asal_id, function (Pertemuan $pertemuan, Ruangan $ruangan, int $pjId) use ($asal) {
            abort_unless($pertemuan->asal?->is($asal), 409, 'Jadwal pertemuan ini baru saja berubah. Coba lagi.');

            $rencana = $this->salinan($pertemuan, [
                'ruangan_id' => $asal->ruangan_asal_id,
                'tanggal' => $asal->tanggal_asal->toDateString(),
                'jam_mulai' => $asal->jam_mulai_asal,
                'jam_selesai' => $asal->jam_selesai_asal,
            ]);
            $halangan = Arr::first($this->halanganTujuan($pertemuan, $rencana, $ruangan))
                ?? ($this->peminjamanTerdampak($rencana)->isEmpty() ? null : "{$ruangan->nama_singkat} sudah dipinjam pada jam itu.");
            abort_if($halangan !== null, 409, "Belum bisa dikembalikan ke jadwal asal. {$halangan}");

            $sebelum = $this->ringkasan($pertemuan);
            $this->simpanPertemuan($pertemuan, [
                ...$rencana->only(['ruangan_id', 'jam_mulai', 'jam_selesai']),
                'tanggal' => $rencana->tanggal->toDateString(),
                'dipindahkan' => false,
            ]);
            $pertemuan->perpindahan()->where('status', 'berlaku')->update(['status' => 'dibatalkan', 'dibatalkan_pada' => now()]);
            $this->catatLog($pjId, 'pertemuan.dikembalikan', $pertemuan, $sebelum);

            return $pertemuan;
        });
    }

    private function proses(int $id, int $ruanganId, Closure $aksi): Pertemuan
    {
        $kelas = Pertemuan::query()->with('jadwal.kelas')->findOrFail($id)->jadwal->kelas;

        return DB::transaction(function () use ($id, $ruanganId, $kelas, $aksi) {
            $pjId = $this->transaksi->kunciPelaku(User::ROLE_MAHASISWA);
            Semester::query()->whereKey($kelas->semester_id)->sharedLock()->firstOrFail();
            Kelas::query()->whereKey($kelas->id)->lockForUpdate()->firstOrFail();
            $ruangan = $this->transaksi->kunciRuangan($ruanganId);
            $pertemuan = Pertemuan::query()->lockForUpdate()->findOrFail($id)->load(self::RELASI);
            $this->pastikanBisaDiatur($pertemuan);

            return $aksi($pertemuan, $ruangan, $pjId);
        });
    }

    private function pastikanBisaDiatur(Pertemuan $pertemuan): void
    {
        abort_unless($this->aksesPj->bolehKelolaJadwal($pertemuan->jadwal_id), 403);
        abort_unless($pertemuan->mulai_pada->isFuture(), 409, 'Pertemuan ini sudah dimulai, jadi jadwalnya tidak bisa diubah lagi.');
    }

    private function rencana(Pertemuan $pertemuan, array $data): Pertemuan
    {
        $jamMulai = $data['jam_mulai'].':00';

        return $this->salinan($pertemuan, [
            'ruangan_id' => isset($data['ruangan_id']) ? (int) $data['ruangan_id'] : null,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $pertemuan->jadwal->jenis_kegiatan === 'kuliah'
                ? $this->aturan->jamSelesaiKuliah($jamMulai, $pertemuan->jadwal->mataKuliah->sks)
                : $data['jam_selesai'].':00',
        ]);
    }

    private function salinan(Pertemuan $pertemuan, array $ubahan): Pertemuan
    {
        return (clone $pertemuan)->fill($ubahan);
    }

    private function masalah(Pertemuan $pertemuan, Pertemuan $rencana, Ruangan $ruangan): array
    {
        return match (true) {
            $rencana->isClean() => ['ruangan_id' => 'Pilih ruangan, tanggal, atau jam yang berbeda dari jadwal sekarang.'],
            $this->samaDenganAsal($pertemuan, $rencana) => ['ruangan_id' => 'Itu jadwal asalnya. Pakai Kembalikan ke jadwal asal di rincian pertemuan.'],
            default => $this->halanganTujuan($pertemuan, $rencana, $ruangan),
        };
    }

    private function samaDenganAsal(Pertemuan $pertemuan, Pertemuan $rencana): bool
    {
        $asal = $pertemuan->asal;

        return $asal !== null
            && $asal->ruangan_asal_id === $rencana->ruangan_id
            && $asal->tanggal_asal->isSameDay($rencana->tanggal)
            && $asal->jam_mulai_asal === $rencana->jam_mulai
            && $asal->jam_selesai_asal === $rencana->jam_selesai;
    }

    private function halanganTujuan(Pertemuan $pertemuan, Pertemuan $rencana, Ruangan $ruangan): array
    {
        $semester = $pertemuan->jadwal->kelas->semester;
        if ($rencana->tanggal->lt($semester->tanggal_mulai) || $rencana->tanggal->gt($semester->tanggal_selesai)) {
            return ['tanggal' => "Pilih tanggal antara {$this->tanggal($semester->tanggal_mulai)} dan {$this->tanggal($semester->tanggal_selesai)}."];
        }
        if ($this->ketersediaan->sudahLewat($rencana->tanggal, $rencana->jam_mulai)) {
            return ['jam_mulai' => KetersediaanService::JAM_LEWAT];
        }

        $pelanggaran = $this->aturan->pelanggaran($ruangan, $rencana->tanggal->dayOfWeekIso, $rencana->jam_mulai, $rencana->jam_selesai);
        if ($pelanggaran !== []) {
            $kolom = array_key_first($pelanggaran);

            return [$kolom === 'hari' ? 'tanggal' : $kolom => $pelanggaran[$kolom]];
        }

        $bentrok = $this->bentrok
            ->cari($ruangan->id, [$rencana->tanggal->toDateString()], $rencana->jam_mulai, $rencana->jam_selesai, [$pertemuan->id], $pertemuan->jadwal->kelas_id)
            ->firstWhere('jenis', '!=', 'peminjaman');
        if ($bentrok) {
            return ['ruangan_id' => $bentrok['penyebab'] === 'kelas' ? $this->pesanBentrokKelas($bentrok) : $this->transaksi->pesanBentrok($ruangan, $bentrok)];
        }

        $bersurat = $this->peminjamanTerdampak($rencana)->firstWhere('bersurat', true);

        return $bersurat
            ? ['ruangan_id' => "{$ruangan->nama_singkat} dipinjam dengan surat resmi pukul {$bersurat->rentang_jam}, jadi tidak bisa dipakai. Pilih ruangan atau waktu lain."]
            : [];
    }

    private function peminjamanTerdampak(Pertemuan $rencana): Collection
    {
        return $this->bentrok
            ->peminjaman([$rencana->tanggal->toDateString()], $rencana->jam_mulai, $rencana->jam_selesai)
            ->where('ruangan_id', $rencana->ruangan_id)
            ->values();
    }

    private function pastikanDikonfirmasi(Collection $peminjaman, string $dikonfirmasi, Ruangan $ruangan): void
    {
        if ($peminjaman->pluck('id')->diff(explode(',', $dikonfirmasi))->isNotEmpty()) {
            throw ValidationException::withMessages([
                'dialihkan' => "{$ruangan->nama_singkat} sedang dipinjam pada jam itu. Konfirmasi dulu kalau tetap ingin memakainya.",
            ]);
        }
    }

    private function statusRuangan(Daftar $ruangans, Pertemuan $rencana): Collection
    {
        $waktu = [[$rencana->tanggal->toDateString()], $rencana->jam_mulai, $rencana->jam_selesai];
        $terisi = $this->bentrok->ruanganTerisi(...$waktu, abaikanPertemuan: [$rencana->id], denganPeminjaman: false);
        $peminjaman = $this->bentrok->peminjaman(...$waktu)->groupBy('ruangan_id');

        return $ruangans->toBase()->mapWithKeys(fn (Ruangan $ruangan) => [
            $ruangan->id => match (true) {
                $this->aturan->pelanggaran($ruangan, $rencana->tanggal->dayOfWeekIso, $rencana->jam_mulai, $rencana->jam_selesai) !== [] => 'Tutup',
                in_array($ruangan->id, $terisi, true),
                $peminjaman->get($ruangan->id)?->contains('bersurat', true) => 'Terisi',
                $peminjaman->has($ruangan->id) => 'Dipinjam',
                default => 'Kosong',
            },
        ]);
    }

    private function catatPerpindahan(Pertemuan $pertemuan, Pertemuan $rencana, int $pjId, string $alasan): PerpindahanPertemuan
    {
        $perpindahan = $pertemuan->perpindahan()->make([
            'diubah_oleh' => $pjId,
            'tanggal_asal' => $pertemuan->tanggal->toDateString(),
            'ruangan_asal_id' => $pertemuan->ruangan_id,
            'jam_mulai_asal' => $pertemuan->jam_mulai,
            'jam_selesai_asal' => $pertemuan->jam_selesai,
            'tanggal_baru' => $rencana->tanggal->toDateString(),
            'ruangan_baru_id' => $rencana->ruangan_id,
            'jam_mulai_baru' => $rencana->jam_mulai,
            'jam_selesai_baru' => $rencana->jam_selesai,
            'alasan' => $alasan,
            'status' => 'berlaku',
        ]);
        abort_unless($perpindahan->save(), 500);

        return $perpindahan;
    }

    private function simpanPertemuan(Pertemuan $pertemuan, array $isian): void
    {
        abort_unless($pertemuan->fill($isian)->save(), 500);
        $pertemuan->load(['ruangan', 'perpindahan']);
    }

    private function ringkasan(Pertemuan $pertemuan): array
    {
        return [
            'tanggal' => $pertemuan->tanggal->toDateString(),
            'jam_mulai' => $pertemuan->jam_mulai,
            'jam_selesai' => $pertemuan->jam_selesai,
            'ruangan' => $pertemuan->ruangan->nama,
        ];
    }

    private function catatLog(int $pjId, string $tindakan, Pertemuan $pertemuan, array $sebelum, ?string $alasan = null): void
    {
        $jadwal = $pertemuan->jadwal;
        $log = new LogAktivitas([
            'pelaku_id' => $pjId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(Pertemuan::class),
            'subjek_id' => $pertemuan->id,
            'ruangan_id' => $pertemuan->ruangan_id,
            'semester_id' => $jadwal->kelas->semester_id,
            'alasan' => $alasan,
            'data' => [
                'kelas_id' => $jadwal->kelas_id,
                'kelas' => $jadwal->kelas->nama,
                'mata_kuliah' => $jadwal->mataKuliah->nama,
                'jenis_kegiatan' => $jadwal->jenis_kegiatan,
                'sebelum' => $sebelum,
                'sesudah' => $this->ringkasan($pertemuan),
            ],
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan perpindahan pertemuan gagal.');
        }
    }

    private function pesanBentrokKelas(array $bentrok): string
    {
        $jam = str_replace(':', '.', "{$bentrok['jam_mulai']}–{$bentrok['jam_selesai']}");

        return "Kelas ini sudah punya {$bentrok['keterangan']} pukul {$jam} di {$bentrok['ruangan']}.";
    }

    private function tanggal(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }
}
