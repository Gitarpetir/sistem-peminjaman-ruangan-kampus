<?php

namespace App\Services;

use App\Exceptions\JadwalBentrok;
use App\Models\JadwalUtama;
use App\Models\Pertemuan;
use App\Models\Semester;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class RangkaianPertemuanService
{
    private const FORMAT_MINGGU = 'o-W';

    public function __construct(private readonly BentrokService $bentrok) {}

    public function buat(JadwalUtama $jadwal, Semester $semester): void
    {
        $this->pastikanTidakKosong(
            $this->simpanRangkaian($jadwal, $jadwal->id, $this->tanggalMendatang($jadwal, $semester), new Collection),
        );
    }

    public function perbarui(JadwalUtama $jadwal, Semester $semester): void
    {
        $this->pastikanTidakKosong($this->susunUlang($jadwal, $semester));
    }

    public function gantikan(JadwalUtama $lama, JadwalUtama $baru, Semester $semester): void
    {
        $indukId = $this->indukId($lama);
        $rangkaian = $this->rangkaian($indukId);

        $this->pastikanTidakKosong(
            $this->simpanRencana($baru, $indukId, $this->rencanaPengganti($lama, $baru, $semester, $rangkaian), $rangkaian),
        );
    }

    public function periksaPengganti(JadwalUtama $lama, JadwalUtama $baru, Semester $semester): array
    {
        $rencana = $this->rencanaPengganti($lama, $baru, $semester, $this->rangkaian($this->indukId($lama)));

        return $this->periksaRencana($baru, array_keys($rencana), array_column(array_filter($rencana), 'id'));
    }

    public function semuaVersi(JadwalUtama $jadwal): Collection
    {
        return JadwalUtama::query()
            ->whereKey($this->rangkaian($this->indukId($jadwal))->pluck('jadwal_id')->push($jadwal->id)->unique()->all())
            ->orderBy('id')
            ->get();
    }

    public function susunUlang(JadwalUtama $jadwal, Semester $semester): int
    {
        $indukId = $this->indukId($jadwal);
        $rangkaian = $this->rangkaian($indukId);
        $tanggal = $this->tanggalMendatang($jadwal, $semester);

        if ($this->bisaDisusunUlang($jadwal)) {
            Pertemuan::query()->whereKey($rangkaian->modelKeys())->delete();

            return $this->simpanRangkaian($jadwal, $indukId, $tanggal, new Collection);
        }

        $this->hapusDiLuarSemester($jadwal, $semester, $rangkaian);

        return $this->simpanRangkaian($jadwal, $indukId, $tanggal, $rangkaian);
    }

    public function periksa(JadwalUtama $jadwal, Semester $semester): array
    {
        $rangkaian = $jadwal->exists ? $this->rangkaian($this->indukId($jadwal)) : new Collection;
        $diganti = $rangkaian->isEmpty() || $this->bisaDisusunUlang($jadwal);
        $rencana = $this->rencana($jadwal, $this->tanggalMendatang($jadwal, $semester), $diganti ? new Collection : $rangkaian);

        return $this->periksaRencana(
            $jadwal,
            array_keys($rencana),
            $diganti ? $rangkaian->modelKeys() : array_column(array_filter($rencana), 'id'),
        );
    }

    private function periksaRencana(JadwalUtama $jadwal, array $tanggal, array $abaikan): array
    {
        $jam = [$jadwal->jam_mulai, $jadwal->jam_selesai];

        return [
            'tanggal' => $tanggal,
            'ruangan_terisi' => $this->bentrok->ruanganTerisi($tanggal, ...$jam, abaikanPertemuan: $abaikan),
            'bentrok' => $this->bentrok->cari((int) $jadwal->ruangan_id, $tanggal, ...$jam, abaikanPertemuan: $abaikan, kelasId: $jadwal->kelas_id),
        ];
    }

    public function bisaDisusunUlang(JadwalUtama $jadwal): bool
    {
        return $this->rangkaian($this->indukId($jadwal))->every(
            fn (Pertemuan $pertemuan) => $this->bisaDiganti($pertemuan, $jadwal) && $pertemuan->perpindahan->isEmpty(),
        );
    }

    public function punyaPertemuanMendatang(JadwalUtama $jadwal): bool
    {
        return $jadwal->pertemuan()->get()->contains($this->belumDimulai(...));
    }

    private function simpanRangkaian(JadwalUtama $jadwal, int $indukId, array $tanggal, Collection $rangkaian): int
    {
        return $this->simpanRencana($jadwal, $indukId, $this->rencana($jadwal, $tanggal, $rangkaian), $rangkaian);
    }

    private function simpanRencana(JadwalUtama $jadwal, int $indukId, array $rencana, Collection $rangkaian): int
    {
        $this->pastikanTidakBentrok($jadwal, $rencana);

        $nomorTerakhir = (int) $rangkaian->max('nomor_pertemuan');

        foreach ($rencana as $hari => $lama) {
            $pertemuan = $lama ?? new Pertemuan([
                'jadwal_induk_id' => $indukId,
                'nomor_pertemuan' => ++$nomorTerakhir,
            ]);

            $pertemuan->fill([
                'jadwal_id' => $jadwal->id,
                'tanggal_asli' => $hari,
                'tanggal' => $hari,
                'ruangan_id' => $jadwal->ruangan_id,
                'jam_mulai' => $jadwal->jam_mulai,
                'jam_selesai' => $jadwal->jam_selesai,
            ]);
            abort_unless($pertemuan->save(), 500);
        }

        return count($rencana);
    }

    private function rencana(JadwalUtama $jadwal, array $tanggal, Collection $rangkaian): array
    {
        return $this->petakan($tanggal, $rangkaian, fn (Pertemuan $pertemuan) => $this->bisaDiganti($pertemuan, $jadwal));
    }

    private function rencanaPengganti(JadwalUtama $lama, JadwalUtama $baru, Semester $semester, Collection $rangkaian): array
    {
        return $this->petakan(
            $this->tanggalMendatang($baru, $semester),
            $rangkaian,
            fn (Pertemuan $pertemuan) => $this->bisaDiganti($pertemuan, $lama) && $pertemuan->tanggal_asli->gte($baru->berlaku_mulai),
        );
    }

    private function petakan(array $tanggal, Collection $rangkaian, Closure $bisaDiganti): array
    {
        $perMinggu = $rangkaian->keyBy(fn (Pertemuan $pertemuan) => $pertemuan->tanggal_asli->format(self::FORMAT_MINGGU));
        $rencana = [];

        foreach ($tanggal as $hari) {
            $lama = $perMinggu->get($hari->format(self::FORMAT_MINGGU));

            if ($lama === null || $bisaDiganti($lama)) {
                $rencana[$hari->toDateString()] = $lama;
            }
        }

        return $rencana;
    }

    private function pastikanTidakKosong(int $jumlahPertemuan): void
    {
        if ($jumlahPertemuan === 0) {
            throw ValidationException::withMessages([
                'hari' => 'Tidak ada tanggal pertemuan mendatang pada semester ini untuk hari dan jam tersebut.',
            ]);
        }
    }

    private function pastikanTidakBentrok(JadwalUtama $jadwal, array $rencana): void
    {
        $bentrok = $this->bentrok->cari(
            $jadwal->ruangan_id,
            array_keys($rencana),
            $jadwal->jam_mulai,
            $jadwal->jam_selesai,
            array_column(array_filter($rencana), 'id'),
            $jadwal->kelas_id,
        );

        if ($bentrok->isNotEmpty()) {
            throw new JadwalBentrok($bentrok);
        }
    }

    private function tanggalMendatang(JadwalUtama $jadwal, Semester $semester): array
    {
        $mulai = $jadwal->berlaku_mulai->toImmutable()->max($semester->tanggal_mulai);
        $tanggal = $mulai->addDays(($jadwal->hari - $mulai->dayOfWeekIso + 7) % 7);
        $hasil = [];

        while ($tanggal->lte($semester->tanggal_selesai)) {
            if ($this->waktuMendatang($tanggal, $jadwal->jam_mulai)) {
                $hasil[] = $tanggal;
            }
            $tanggal = $tanggal->addWeek();
        }

        return $hasil;
    }

    private function hapusDiLuarSemester(JadwalUtama $jadwal, Semester $semester, Collection $rangkaian): void
    {
        foreach ($rangkaian as $kunci => $pertemuan) {
            $tanggalBaru = $pertemuan->tanggal_asli->toImmutable()->startOfWeek()->addDays($jadwal->hari - 1);
            $diLuarSemester = $tanggalBaru->lt($semester->tanggal_mulai) || $tanggalBaru->gt($semester->tanggal_selesai);

            if ($diLuarSemester && $this->bisaDiganti($pertemuan, $jadwal) && $pertemuan->perpindahan->isEmpty()) {
                $pertemuan->delete();
                $rangkaian->forget($kunci);
            }
        }
    }

    private function indukId(JadwalUtama $jadwal): int
    {
        return $jadwal->pertemuan()->value('jadwal_induk_id') ?? $jadwal->id;
    }

    private function rangkaian(int $indukId): Collection
    {
        return Pertemuan::query()
            ->with('perpindahan:id,pertemuan_id')
            ->where('jadwal_induk_id', $indukId)
            ->orderBy('nomor_pertemuan')
            ->get();
    }

    private function bisaDiganti(Pertemuan $pertemuan, JadwalUtama $jadwal): bool
    {
        return $pertemuan->jadwal_id === $jadwal->id
            && ! $pertemuan->dipindahkan
            && $this->belumDimulai($pertemuan);
    }

    private function belumDimulai(Pertemuan $pertemuan): bool
    {
        return $this->waktuMendatang($pertemuan->tanggal, $pertemuan->jam_mulai);
    }

    private function waktuMendatang(CarbonInterface $tanggal, string $jam): bool
    {
        return CarbonImmutable::parse($tanggal->toDateString().' '.$jam, 'Asia/Makassar')->isFuture();
    }
}
