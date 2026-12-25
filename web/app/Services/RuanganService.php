<?php

namespace App\Services;

use App\Exceptions\RuanganMasihDigunakan;
use App\Models\Fasilitas;
use App\Models\LogAktivitas;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RuanganService
{
    private const RELASI_FASILITAS = 'fasilitas:id,nama';

    public function __construct(private readonly DampakPenonaktifanService $dampak) {}

    public function daftar(array $filter = []): Collection
    {
        $query = Ruangan::query()
            ->with(self::RELASI_FASILITAS)
            ->when(filled($filter['q'] ?? null), fn (Builder $query) => $this->cariNamaAtauKode($query, $filter['q']))
            ->when($filter['jenis'] ?? null, fn (Builder $query, string $jenis) => $query->where('jenis', $jenis))
            ->when($filter['kapasitas_min'] ?? null, fn (Builder $query, $minimum) => $query->where('kapasitas', '>=', (int) $minimum))
            ->when($filter['komputer'] ?? false, fn (Builder $query) => $query->where('jumlah_komputer', '>', 0))
            ->when($filter['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_aktif', $status === 'aktif'));

        foreach ($filter['fasilitas'] ?? [] as $fasilitasId) {
            $query->whereHas('fasilitas', fn (Builder $query) => $query->whereKey((int) $fasilitasId));
        }

        return $query->orderBy('jenis')->orderBy('nama')->get();
    }

    public function detail(int $id): Ruangan
    {
        return Ruangan::query()->with(self::RELASI_FASILITAS)->findOrFail($id);
    }

    public function daftarFasilitas(): Collection
    {
        return Fasilitas::query()->orderBy('nama')->get(['id', 'nama']);
    }

    public function daftarKapasitas(): array
    {
        return Ruangan::query()->distinct()->orderBy('kapasitas')->pluck('kapasitas')->all();
    }

    public function tambah(array $data): Ruangan
    {
        return $this->simpan(new Ruangan(['is_aktif' => true]), $data);
    }

    public function ubah(int $id, array $data): Ruangan
    {
        return $this->simpan(Ruangan::query()->findOrFail($id), $data);
    }

    public function aktifkan(int $id): Ruangan
    {
        return $this->ubahStatus($id, true);
    }

    public function nonaktifkan(int $id): Ruangan
    {
        return $this->ubahStatus($id, false);
    }

    private function cariNamaAtauKode(Builder $query, string $kataKunci): void
    {
        $pola = '%'.strtr($kataKunci, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("nama LIKE ? ESCAPE '!'", [$pola])
            ->orWhereRaw("kode LIKE ? ESCAPE '!'", [$pola]));
    }

    private function simpan(Ruangan $ruangan, array $data): Ruangan
    {
        try {
            return DB::transaction(function () use ($ruangan, $data) {
                $adminId = $this->kunciAdminAktif();
                $ruanganBaru = ! $ruangan->exists;

                if (! $ruanganBaru) {
                    $ruangan = Ruangan::query()->lockForUpdate()->findOrFail($ruangan->id);
                }

                $dataLama = $ruanganBaru ? null : $this->ringkasan($ruangan);
                $kolomBerubah = $this->terapkan($ruangan, $data);

                if ($kolomBerubah !== []) {
                    $this->catatLog($adminId, $ruanganBaru ? 'ruangan.dibuat' : 'ruangan.diubah', $ruangan, $dataLama ? $this->status($ruangan) : null, [
                        ...$this->ringkasan($ruangan),
                        'kolom_berubah' => $kolomBerubah,
                        ...($dataLama ? ['sebelum' => $dataLama] : []),
                    ]);
                }

                return $ruangan->load(self::RELASI_FASILITAS);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw $this->kesalahanDuplikat($exception);
        }
    }

    private function terapkan(Ruangan $ruangan, array $data): array
    {
        $ruangan->fill([
            'kode' => $data['kode'] ?? null,
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'kapasitas' => (int) $data['kapasitas'],
            'jumlah_komputer' => (int) $data['jumlah_komputer'],
        ]);
        $kolomBerubah = array_keys($ruangan->getDirty());
        abort_unless($ruangan->save(), 500);

        $perubahanFasilitas = $ruangan->fasilitas()->sync($this->idFasilitas($data));
        if (array_filter($perubahanFasilitas) !== []) {
            $kolomBerubah[] = 'fasilitas';
        }

        return $kolomBerubah;
    }

    private function idFasilitas(array $data): array
    {
        $idTerpilih = array_map('intval', $data['fasilitas'] ?? []);
        $idBaru = array_map($this->temukanAtauBuatFasilitas(...), array_filter($data['fasilitas_baru'] ?? [], filled(...)));

        return array_values(array_unique([...$idTerpilih, ...$idBaru]));
    }

    private function temukanAtauBuatFasilitas(string $nama): int
    {
        $fasilitas = Fasilitas::query()->whereRaw('LOWER(nama) = LOWER(?)', [$nama])->first()
            ?? Fasilitas::create(['nama' => $nama]);

        return $fasilitas->id;
    }

    private function kesalahanDuplikat(UniqueConstraintViolationException $exception): ValidationException
    {
        $detail = $exception->errorInfo[2] ?? '';

        return ValidationException::withMessages(match (true) {
            str_contains($detail, 'fasilitas_nama_unique'), str_contains($detail, 'fasilitas.nama') => ['fasilitas_baru' => 'Fasilitas baru sudah ditambahkan. Muat ulang halaman, lalu pilih dari daftar.'],
            str_contains($detail, 'ruangan_kode_unique'), str_contains($detail, 'ruangan.kode') => ['kode' => 'Kode ruangan sudah digunakan.'],
            str_contains($detail, 'ruangan_nama_unique'), str_contains($detail, 'ruangan.nama') => ['nama' => 'Nama ruangan sudah digunakan.'],
            default => throw $exception,
        });
    }

    private function ubahStatus(int $id, bool $aktif): Ruangan
    {
        return DB::transaction(function () use ($id, $aktif) {
            $adminId = $this->kunciAdminAktif();
            $ruangan = Ruangan::query()->lockForUpdate()->findOrFail($id);

            if ($ruangan->is_aktif === $aktif) {
                return $ruangan;
            }

            if (! $aktif) {
                $this->pastikanTidakDigunakan($ruangan);
            }

            $statusLama = $this->status($ruangan);
            $ruangan->is_aktif = $aktif;
            abort_unless($ruangan->save(), 500);

            $this->catatLog($adminId, $aktif ? 'ruangan.diaktifkan' : 'ruangan.dinonaktifkan', $ruangan, $statusLama, [
                'kode' => $ruangan->kode,
                'nama' => $ruangan->nama,
            ]);

            return $ruangan;
        });
    }

    private function pastikanTidakDigunakan(Ruangan $ruangan): void
    {
        $dampak = $this->dampak->periksa($ruangan->id);

        if (! $dampak['bisa_dinonaktifkan']) {
            throw new RuanganMasihDigunakan($dampak);
        }
    }

    private function ringkasan(Ruangan $ruangan): array
    {
        return [
            ...$ruangan->only(['kode', 'nama', 'jenis', 'kapasitas', 'jumlah_komputer']),
            'fasilitas' => $ruangan->fasilitas()->orderBy('nama')->pluck('nama')->all(),
        ];
    }

    private function status(Ruangan $ruangan): string
    {
        return $ruangan->is_aktif ? 'aktif' : 'nonaktif';
    }

    private function catatLog(int $pelakuId, string $tindakan, Ruangan $ruangan, ?string $statusLama, array $data): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(Ruangan::class),
            'subjek_id' => $ruangan->id,
            'ruangan_id' => $ruangan->id,
            'status_sebelum' => $statusLama,
            'status_sesudah' => $this->status($ruangan),
            'data' => $data,
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas ruangan gagal.');
        }
    }

    private function kunciAdminAktif(): int
    {
        $adminId = User::query()
            ->whereKey(Auth::id())
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->sharedLock()
            ->value('id');
        abort_unless($adminId, 403);

        return $adminId;
    }
}
