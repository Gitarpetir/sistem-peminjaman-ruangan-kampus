<?php

namespace App\Services;

use App\Models\JadwalUtama;
use App\Models\PengajuanJadwalPermanen;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as Daftar;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PerubahanPermanenService
{
    private const RELASI = ['kelas.semester', 'mataKuliah', 'ruangan'];

    private const JUMLAH_TAMPIL = 5;

    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly AksesPjService $aksesPj,
        private readonly TransaksiPermanenService $transaksi,
    ) {}

    public function pertemuan(int $id): Pertemuan
    {
        $pertemuan = Pertemuan::query()->findOrFail($id);
        abort_unless($this->aksesPj->bolehKelolaJadwal($pertemuan->jadwal_id), 403);

        return $pertemuan->setRelation('jadwal', $this->jadwal($pertemuan->jadwal_id));
    }

    public function milik(User $mahasiswa): Daftar
    {
        return PengajuanJadwalPermanen::query()
            ->where('diajukan_oleh', $mahasiswa->id)
            ->whereHas('jadwal', fn ($jadwal) => $jadwal->whereIn('kelas_id', $this->aksesPj->kelasDipegang()))
            ->with(['jadwal.kelas', 'jadwal.mataKuliah', 'jadwal.ruangan', 'ruanganBaru'])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest('id')
            ->limit(self::JUMLAH_TAMPIL)
            ->get();
    }

    public function pratinjau(int $pertemuanId, array $data, Daftar $ruangans): array
    {
        $jadwal = $this->pertemuan($pertemuanId)->jadwal;
        $calon = $this->calon($jadwal, $data);
        $ruangan = $ruangans->find($calon->ruangan_id);
        $hasil = $this->transaksi->periksa($jadwal, $calon, $ruangan);
        $masalah = $this->masihMenunggu($jadwal) ?? Arr::first($hasil['masalah']);

        return [
            'boleh' => $masalah === null,
            'belum_diubah' => $this->transaksi->sama($jadwal, $calon),
            'pesan' => $masalah ?? "{$ruangan->nama_singkat} kosong di semua tanggalnya.",
            'waktu' => 'Setiap '.TemplateExcelJadwal::HARI[$calon->hari].", {$calon->rentang_jam}",
            'catatan' => $masalah === null ? $this->cakupan($hasil['tanggal']) : '',
            'jam_selesai' => str_replace(':', '.', substr($calon->jam_selesai, 0, 5)),
            'status' => $ruangans->toBase()->mapWithKeys(fn (Ruangan $item) => [
                $item->id => match (true) {
                    $this->aturan->pelanggaran($item, $calon->hari, $calon->jam_mulai, $calon->jam_selesai) !== [] => 'Tutup',
                    in_array($item->id, $hasil['ruangan_terisi'], true) => 'Terisi',
                    default => 'Kosong',
                },
            ]),
        ];
    }

    public function ajukan(int $pertemuanId, array $data): PengajuanJadwalPermanen
    {
        $jadwalAwal = $this->pertemuan($pertemuanId)->jadwal;

        return $this->transaksi->kunci(User::ROLE_MAHASISWA, $jadwalAwal, (int) $data['ruangan_id'], function (Ruangan $ruangan, int $pjId) use ($pertemuanId, $data) {
            $jadwal = $this->pertemuan($pertemuanId)->jadwal;
            $menunggu = $this->masihMenunggu($jadwal);
            abort_if($menunggu !== null, 409, $menunggu);

            $calon = $this->calon($jadwal, $data);
            $masalah = $this->transaksi->periksa($jadwal, $calon, $ruangan)['masalah'];
            if ($masalah !== []) {
                throw ValidationException::withMessages($masalah);
            }

            $pengajuan = new PengajuanJadwalPermanen([
                'jadwal_id' => $jadwal->id,
                'diajukan_oleh' => $pjId,
                'ruangan_baru_id' => $ruangan->id,
                'hari_baru' => $calon->hari,
                'jam_mulai_baru' => $calon->jam_mulai,
                'jam_selesai_baru' => $calon->jam_selesai,
                'tanggal_efektif' => $data['tanggal_efektif'],
                'alasan' => $data['alasan'],
                'status' => 'menunggu',
            ]);
            abort_unless($pengajuan->save(), 500);
            $this->transaksi->catatLog($pengajuan, $pjId, null, $data['alasan']);

            return $pengajuan;
        });
    }

    public function batalkan(int $id): void
    {
        $this->transaksi->proses($id, User::ROLE_MAHASISWA, function (PengajuanJadwalPermanen $pengajuan, int $pjId) {
            abort_unless($pengajuan->diajukan_oleh === $pjId, 403);
            abort_unless($pengajuan->status === 'menunggu', 409, "Usulan ini sudah {$pengajuan->status}.");
            $this->transaksi->ubahStatus($pengajuan, 'dibatalkan', $pjId);
        });
    }

    private function jadwal(int $id): JadwalUtama
    {
        return JadwalUtama::query()->findOrFail($id)->versiTerbaru()->load(self::RELASI);
    }

    private function calon(JadwalUtama $jadwal, array $data): JadwalUtama
    {
        $jamMulai = $data['jam_mulai'].':00';

        return $this->transaksi->calon($jadwal, [
            'ruangan_id' => isset($data['ruangan_id']) ? (int) $data['ruangan_id'] : null,
            'hari' => (int) $data['hari'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jadwal->jenis_kegiatan === 'kuliah'
                ? $this->aturan->jamSelesaiKuliah($jamMulai, $jadwal->mataKuliah->sks)
                : $data['jam_selesai'].':00',
            'tanggal_efektif' => $data['tanggal_efektif'],
        ]);
    }

    private function masihMenunggu(JadwalUtama $jadwal): ?string
    {
        return $jadwal->pengajuanPerubahan()->where('status', 'menunggu')->exists()
            ? 'Usulan sebelumnya untuk jadwal ini masih menunggu keputusan. Batalkan dulu kalau ingin menggantinya.'
            : null;
    }

    private function cakupan(array $tanggal): string
    {
        $mulai = Carbon::parse($tanggal[0])->locale('id')->translatedFormat('j F Y');

        return count($tanggal)." pertemuan ikut pindah, mulai {$mulai}.";
    }
}
