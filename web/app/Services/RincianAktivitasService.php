<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RincianAktivitasService
{
    private const LABEL = [
        'kode' => 'Kode',
        'nama' => 'Nama',
        'jenis' => 'Jenis',
        'kapasitas' => 'Kapasitas',
        'jumlah_komputer' => 'Jumlah komputer',
        'fasilitas' => 'Fasilitas',
        'tahun_akademik' => 'Tahun akademik',
        'tanggal_mulai' => 'Tanggal mulai',
        'tanggal_selesai' => 'Tanggal selesai',
        'mata_kuliah_id' => 'Mata kuliah',
        'semester_id' => 'Semester kelas',
        'kelas' => 'Kelas',
        'jenis_kegiatan' => 'Kegiatan',
        'ruangan' => 'Ruangan',
        'hari' => 'Hari',
        'jam_mulai' => 'Jam mulai',
        'jam_selesai' => 'Jam selesai',
        'berlaku_mulai' => 'Berlaku mulai',
        'berlaku_sampai' => 'Berlaku sampai',
    ];

    private const LABEL_OBJEK = [
        'peminjaman' => 'Pemakaian',
        'jadwal' => 'Kelas',
        'pj' => 'Kelas',
        'ruangan' => 'Ruangan',
        'kelas' => 'Kelas',
        'semester' => 'Semester',
        'akun' => 'Akun',
        'pesan' => 'Topik',
    ];

    private const KOLOM_AKUN = [
        'username' => 'NIM atau NIP',
        'name' => 'nama',
        'email' => 'email',
        'angkatan' => 'angkatan',
        'profil' => 'profil',
    ];

    private const KOSONG = 'kosong';

    public function susun(Collection $daftar, User $pembaca): Collection
    {
        $kelasPj = $this->kelasPj($daftar);
        $kelasPengalih = $this->kelasPengalih($daftar);

        return $daftar->map(function (LogAktivitas $log) use ($pembaca, $kelasPj, $kelasPengalih) {
            $objek = $this->objek($log, $kelasPj);

            return [
                'id' => $log->id,
                'judul' => $log->nama_tindakan,
                'waktu' => $log->created_at,
                'pelaku' => $this->pelaku($log, $pembaca),
                'objek' => $objek,
                'rincian' => array_filter([
                    'Waktu' => $log->created_at->copy()->locale('id')->translatedFormat('l, j F Y, H.i').' WITA',
                    'Dilakukan oleh' => $this->pelaku($log, $pembaca, true),
                    'Mahasiswa' => $this->mahasiswaTerkait($log, $pembaca),
                    self::LABEL_OBJEK[$log->jenis] ?? 'Data' => $objek,
                    'Dipakai untuk kelas' => $log->jenis_tindakan === 'peminjaman.dialihkan' ? $kelasPengalih->get($log->subjek_id) : null,
                    ...$this->perubahan($log),
                    'Status' => $this->status($log),
                    'Alasan' => $log->alasan,
                    'Semester' => $log->jenis === 'semester' ? null : $log->semester?->nama,
                ], filled(...)),
            ];
        });
    }

    private function pelaku(LogAktivitas $log, User $pembaca, bool $lengkap = false): string
    {
        return match (true) {
            $log->pelaku === null => 'Sistem',
            $pembaca->role === User::ROLE_ADMIN => $lengkap ? $this->identitas($log->pelaku) : $log->pelaku->name,
            $log->pelaku->is($pembaca) => 'Kamu',
            $log->pelaku->role === User::ROLE_ADMIN => 'Admin Prodi',
            default => 'PJ kelas',
        };
    }

    private function identitas(?User $pengguna): ?string
    {
        return $pengguna ? "{$pengguna->name}, {$pengguna->username}" : null;
    }

    private function mahasiswaTerkait(LogAktivitas $log, User $pembaca): ?string
    {
        $perlu = $pembaca->role === User::ROLE_ADMIN && $log->jenis !== 'akun' && $log->pengguna_terkait_id !== $log->pelaku_id;

        return $perlu ? $this->identitas($log->penggunaTerkait) : null;
    }

    private function objek(LogAktivitas $log, Collection $kelasPj): string
    {
        $data = $log->data ?? [];

        return match (true) {
            $log->jenis === 'peminjaman' => $this->waktu([...$data, 'ruangan' => $log->ruangan?->nama]),
            $log->jenis === 'pj' => $kelasPj->get($data['kelas_id'] ?? null, ''),
            $log->jenis_tindakan === 'jadwal.diimpor' => "{$data['jumlah']} jadwal",
            $log->jenis === 'jadwal' => "{$data['mata_kuliah']}, {$data['kelas']}",
            $log->jenis === 'kelas' => "{$data['nama_mata_kuliah']}, {$data['nama']}",
            $log->jenis === 'semester' => Str::ucfirst($data['jenis'])." {$data['tahun_akademik']}",
            $log->jenis === 'akun' => $this->identitas($log->penggunaTerkait),
            $log->jenis === 'pesan' => $data['topik'],
            default => $data['nama'] ?? '',
        };
    }

    private function perubahan(LogAktivitas $log): array
    {
        $data = $log->data ?? [];

        return match (true) {
            Str::startsWith($log->jenis_tindakan, 'jadwal_permanen.') => [
                'Jadwal lama' => $data['sebelum'],
                'Jadwal baru' => $data['sesudah'],
                'Mulai berlaku' => $this->nilai('tanggal_mulai', $data['tanggal_efektif']),
            ],
            Str::startsWith($log->jenis_tindakan, 'pertemuan.') => [
                'Semula' => $this->waktu($data['sebelum']),
                'Menjadi' => $this->waktu($data['sesudah']),
            ],
            Str::endsWith($log->jenis_tindakan, ['mahasiswa.diubah', 'dosen.diubah']) => [
                'Yang diubah' => Str::ucfirst(implode(', ', array_intersect_key(self::KOLOM_AKUN, array_flip($data['kolom_berubah'])))),
            ],
            isset($data['sebelum']) => $this->selisih($data['sebelum'], $data),
            $log->jenis === 'jadwal' && isset($data['hari']) => [
                'Jadwal' => $this->nilai('hari', $data['hari']).", {$this->jam($data)} di {$data['ruangan']}",
            ],
            default => [],
        };
    }

    private function selisih(array $sebelum, array $sesudah): array
    {
        return collect(self::LABEL)
            ->filter(fn (string $label, string $kolom) => array_key_exists($kolom, $sebelum) && array_key_exists($kolom, $sesudah) && $sebelum[$kolom] !== $sesudah[$kolom])
            ->mapWithKeys(fn (string $label, string $kolom) => [
                $label => $this->nilai($kolom, $sebelum[$kolom]).' menjadi '.$this->nilai($kolom, $sesudah[$kolom]),
            ])
            ->all();
    }

    private function nilai(string $kolom, mixed $nilai): string
    {
        return match (true) {
            blank($nilai) => self::KOSONG,
            is_array($nilai) => implode(', ', $nilai),
            Str::startsWith($kolom, ['tanggal_', 'berlaku_']) => Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y'),
            Str::startsWith($kolom, 'jam_') => $this->pukul($nilai),
            $kolom === 'hari' => TemplateExcelJadwal::HARI[$nilai],
            $kolom === 'jenis' => Ruangan::JENIS[$nilai] ?? Str::ucfirst($nilai),
            $kolom === 'mata_kuliah_id' => MataKuliah::query()->find($nilai)?->nama ?? self::KOSONG,
            $kolom === 'semester_id' => Semester::query()->find($nilai)?->nama ?? self::KOSONG,
            default => (string) $nilai,
        };
    }

    private function waktu(array $data): string
    {
        return implode(', ', array_filter([
            Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('D, j M Y'),
            $this->jam($data).(filled($data['ruangan'] ?? null) ? " di {$data['ruangan']}" : ''),
        ]));
    }

    private function jam(array $data): string
    {
        return "{$this->pukul($data['jam_mulai'])}–{$this->pukul($data['jam_selesai'])}";
    }

    private function pukul(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }

    private function status(LogAktivitas $log): ?string
    {
        if ($log->jenis === 'pesan') {
            return null;
        }

        [$sebelum, $sesudah] = array_map(fn (?string $status) => $status ? Str::ucfirst(str_replace('_', ' ', $status)) : null, [$log->status_sebelum, $log->status_sesudah]);

        return $sebelum && $sesudah && $sebelum !== $sesudah ? "{$sebelum} menjadi ".Str::lower($sesudah) : null;
    }

    private function kelasPj(Collection $daftar): Collection
    {
        $daftarId = $daftar->where('jenis', 'pj')->map(fn (LogAktivitas $log) => Arr::get($log->data, 'kelas_id'))->filter()->unique();

        return $daftarId->isEmpty() ? collect() : Kelas::query()->with('mataKuliah:id,nama')->findMany($daftarId)
            ->mapWithKeys(fn (Kelas $kelas) => [$kelas->id => "{$kelas->mataKuliah->nama}, {$kelas->nama}"]);
    }

    private function kelasPengalih(Collection $daftar): Collection
    {
        $daftarId = $daftar->where('jenis_tindakan', 'peminjaman.dialihkan')->pluck('subjek_id');

        return $daftarId->isEmpty() ? collect() : Peminjaman::query()
            ->with(['perpindahan.pertemuan.jadwal.mataKuliah', 'perpindahan.pertemuan.jadwal.kelas'])
            ->findMany($daftarId)
            ->filter(fn (Peminjaman $pinjam) => $pinjam->perpindahan !== null)
            ->mapWithKeys(function (Peminjaman $pinjam) {
                $jadwal = $pinjam->perpindahan->pertemuan->jadwal;

                return [$pinjam->id => "{$jadwal->mataKuliah->nama}, {$jadwal->kelas->nama}"];
            });
    }
}
