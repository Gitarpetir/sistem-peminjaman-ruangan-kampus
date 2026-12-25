<?php

namespace App\Services;

use App\Exceptions\JadwalBentrok;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ImporJadwalService
{
    private const KOLOM_ISIAN = [
        'kelas_id' => 'kelas',
        'mata_kuliah_id' => 'kode_mata_kuliah',
        'ruangan_id' => 'ruangan',
    ];

    public function __construct(
        private readonly PembacaExcel $pembaca,
        private readonly TemplateExcelJadwal $template,
        private readonly JadwalUtamaService $jadwal,
        private readonly AturanOperasionalService $aturan,
    ) {}

    public function daftarSemester(): Collection
    {
        return Semester::query()
            ->whereDate('tanggal_selesai', '>=', today('Asia/Makassar'))
            ->orderByDesc('aktif')
            ->orderBy('tanggal_mulai')
            ->get(['id', 'tahun_akademik', 'jenis', 'aktif']);
    }

    public function buatTemplate(?int $semesterId): string
    {
        $semesterId ??= $this->daftarSemester()->first()?->id;
        $kelas = Kelas::query()
            ->with('mataKuliah:id,kode,nama')
            ->where('semester_id', $semesterId)
            ->get()
            ->sortBy([['mataKuliah.kode', 'asc'], ['nama', 'asc']]);

        return $this->template->tulis($kelas, $this->ruanganAktif());
    }

    public function impor(UploadedFile $berkas, int $semesterId): int
    {
        $baris = $this->pembaca->baca(
            $berkas->getPathname(),
            TemplateExcelJadwal::KOLOM,
            TemplateExcelJadwal::MAKSIMAL_BARIS,
            'Tidak ada data jadwal.',
            maksimalLembar: 2,
        );
        $isian = $this->terjemahkan($baris, $semesterId);

        return DB::transaction(function () use ($isian, $semesterId) {
            $adminId = $this->jadwal->kunciUntukImpor($semesterId, array_unique(array_column($isian, 'kelas_id')));
            $kesalahan = [];

            foreach ($isian as $nomor => $data) {
                try {
                    $this->jadwal->tambah($data);
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $kolom => $pesan) {
                        $kesalahan += $this->kesalahan($nomor, self::KOLOM_ISIAN[$kolom] ?? $kolom, $pesan[0]);
                    }
                } catch (JadwalBentrok $exception) {
                    $kesalahan += $this->kesalahan($nomor, 'jam_mulai', $this->pesanBentrok($exception));
                }
            }

            if ($kesalahan !== []) {
                throw ValidationException::withMessages($kesalahan);
            }

            $this->catatLog($adminId, $semesterId, count($isian));

            return count($isian);
        });
    }

    private function terjemahkan(array $baris, int $semesterId): array
    {
        $kelas = Kelas::query()->where('semester_id', $semesterId)->get();
        $mataKuliah = MataKuliah::query()->get()->keyBy(fn (MataKuliah $item) => mb_strtolower($item->kode));
        $ruangans = Ruangan::query()->get();
        $isian = $kesalahan = [];

        foreach ($baris as $nomor => $data) {
            $data = $this->rapikan($data);
            $masalah = $this->periksaKosong($data);
            $mk = $mataKuliah->get(mb_strtolower($data['kode_mata_kuliah']));
            $jenis = mb_strtolower($data['jenis_kegiatan']);
            $hari = array_search(ucfirst(str_replace("'", '', mb_strtolower($data['hari']))), TemplateExcelJadwal::HARI, true);
            $kelasDipilih = $mk ? $this->cariKelas($kelas, $mk, $data['kelas']) : null;
            $ruangan = $ruangans->first(fn (Ruangan $item) => in_array(
                mb_strtolower($data['ruangan']),
                [mb_strtolower($item->nama), mb_strtolower((string) $item->kode)],
                true,
            ));

            $masalah += array_filter([
                'kode_mata_kuliah' => $this->masalahMataKuliah($mk, $jenis),
                'kelas' => $mk && ! $kelasDipilih ? 'Kelas tidak ditemukan pada mata kuliah dan semester ini.' : null,
                'jenis_kegiatan' => in_array($jenis, ['kuliah', 'praktikum'], true) ? null : 'Isi Kuliah atau Praktikum.',
                'ruangan' => $ruangan ? null : 'Ruangan tidak ditemukan.',
                'hari' => $hari ? null : 'Isi hari Senin sampai Sabtu.',
                'jam_mulai' => $this->jamValid($data['jam_mulai']) ? null : 'Gunakan format 24 jam, misalnya 08:00.',
                'jam_selesai' => $this->masalahJamSelesai($data, $jenis, $kelasDipilih),
            ]);

            foreach ($masalah as $kolom => $pesan) {
                $kesalahan += $this->kesalahan($nomor, $kolom, $pesan);
            }

            if ($masalah === []) {
                $isian[$nomor] = [
                    'kelas_id' => $kelasDipilih->id,
                    'jenis_kegiatan' => $jenis,
                    'mata_kuliah_id' => $jenis === 'praktikum' && $mk->jenis === 'praktikum' ? $mk->id : null,
                    'ruangan_id' => $ruangan->id,
                    'hari' => $hari,
                    'jam_mulai' => $data['jam_mulai'],
                    'jam_selesai' => $data['jam_selesai'],
                ];
            }
        }

        if ($kesalahan !== []) {
            throw ValidationException::withMessages($kesalahan);
        }

        return $isian;
    }

    private function rapikan(array $data): array
    {
        foreach ($data as $kolom => $nilai) {
            $data[$kolom] = in_array($kolom, ['jam_mulai', 'jam_selesai'], true)
                ? $this->rapikanJam($nilai)
                : preg_replace('/\s+/u', ' ', (string) $nilai);
        }

        return $data;
    }

    private function rapikanJam(mixed $nilai): string
    {
        if (is_numeric($nilai) && $nilai >= 0 && $nilai < 1) {
            $menit = (int) round($nilai * 1440);

            return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
        }

        if (is_int($nilai) || is_float($nilai)) {
            $nilai = number_format($nilai, 2, '.', '');
        }

        return preg_match('/^(\d{1,2})[:.](\d{2})(?::00)?$/', (string) $nilai, $bagian)
            ? sprintf('%02d:%s', $bagian[1], $bagian[2])
            : (string) $nilai;
    }

    private function periksaKosong(array $data): array
    {
        $kosong = array_filter($data, blank(...));
        unset($kosong['jam_selesai']);

        return array_map(fn () => 'Wajib diisi.', $kosong);
    }

    private function cariKelas(Collection $kelas, MataKuliah $mk, string $nama): ?Kelas
    {
        $cocok = $kelas->filter(fn (Kelas $item) => mb_strtolower($item->nama) === mb_strtolower($nama));

        return $cocok->firstWhere('mata_kuliah_id', $mk->id)
            ?? ($mk->teori_id ? $cocok->firstWhere('mata_kuliah_id', $mk->teori_id) : null);
    }

    private function masalahMataKuliah(?MataKuliah $mk, string $jenis): ?string
    {
        return match (true) {
            $mk === null => 'Kode mata kuliah tidak ditemukan.',
            $jenis === 'kuliah' && $mk->jenis === 'praktikum' => 'Kode ini milik praktikum. Gunakan kode mata kuliah teorinya.',
            default => null,
        };
    }

    private function masalahJamSelesai(array $data, string $jenis, ?Kelas $kelas): ?string
    {
        if ($data['jam_selesai'] === '') {
            return $jenis === 'praktikum' ? 'Wajib diisi untuk praktikum.' : null;
        }

        if (! $this->jamValid($data['jam_selesai'])) {
            return 'Gunakan format 24 jam, misalnya 09:40.';
        }

        if ($jenis !== 'kuliah' || ! $kelas || ! $this->jamValid($data['jam_mulai'])) {
            return null;
        }

        $sks = $kelas->mataKuliah->sks;
        $seharusnya = substr($this->aturan->jamSelesaiKuliah($data['jam_mulai'], $sks), 0, 5);

        return $data['jam_selesai'] === $seharusnya
            ? null
            : "Kuliah $sks SKS seharusnya selesai pukul $seharusnya. Perbaiki atau kosongkan kolom ini.";
    }

    private function jamValid(string $jam): bool
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam) === 1;
    }

    private function pesanBentrok(JadwalBentrok $exception): string
    {
        $pertama = $exception->bentrok->first();
        $tanggal = Carbon::parse($pertama['tanggal'])->locale('id')->translatedFormat('d F Y');

        return "Bentrok dengan {$pertama['keterangan']} di {$pertama['ruangan']} pukul {$pertama['jam_mulai']}–{$pertama['jam_selesai']}"
            ." pada {$exception->bentrok->count()} tanggal, mulai $tanggal.";
    }

    private function kesalahan(int $nomor, string $kolom, string $pesan): array
    {
        return ["baris.$nomor.$kolom" => "Baris $nomor, ".TemplateExcelJadwal::KOLOM[$kolom].": $pesan"];
    }

    private function ruanganAktif(): Collection
    {
        return Ruangan::query()->where('is_aktif', true)->orderBy('jenis')->orderBy('nama')->get(['id', 'nama']);
    }

    private function catatLog(int $adminId, int $semesterId, int $jumlah): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $adminId,
            'jenis_tindakan' => 'jadwal.diimpor',
            'subjek_type' => Relation::getMorphAlias(Semester::class),
            'subjek_id' => $semesterId,
            'semester_id' => $semesterId,
            'data' => ['jumlah' => $jumlah],
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan impor jadwal gagal.');
        }
    }
}
