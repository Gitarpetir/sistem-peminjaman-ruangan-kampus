<?php

namespace App\Services;

use App\Events\AktivitasExcelMahasiswa;
use App\Http\Requests\Admin\MahasiswaRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class ExcelMahasiswaService
{
    public function __construct(
        private readonly BerkasExcelMahasiswa $excel,
        private readonly AkunMahasiswaService $akun,
        private readonly TautanKataSandiService $tautan,
    ) {}

    public function template(): string
    {
        $bytes = $this->excel->tulis();
        event(new AktivitasExcelMahasiswa('mahasiswa.template_diunduh', Auth::id(), 0, now()->toDateTimeString()));

        return $bytes;
    }

    public function impor(UploadedFile $file): int
    {
        $rows = $this->excel->baca($file->getPathname());
        $errors = $seen = [];
        foreach ($rows as $i => $row) {
            $validator = Validator::make($row, MahasiswaRequest::aturanIdentitas(), [
                'required' => 'Wajib diisi.',
                'string' => 'Gunakan format teks.',
                'max.string' => 'Maksimal :max karakter.',
                'email' => 'Format email tidak valid.',
                'unique' => 'Sudah digunakan oleh akun lain.',
                'integer' => 'Gunakan bilangan bulat.',
                'between.numeric' => 'Nilai harus antara :min dan :max.',
            ]);
            foreach ($validator->errors()->messages() as $key => $messages) {
                $errors["baris.$i.$key"] = "Baris $i, ".BerkasExcelMahasiswa::KOLOM[$key].': '.$messages[0];
            }
            foreach (['nim', 'email'] as $key) {
                if (! is_string($row[$key]) || $row[$key] === '') {
                    continue;
                }
                $value = mb_strtolower($row[$key]);
                if (isset($seen[$key][$value])) {
                    $errors["baris.$i.$key"] = "Baris $i, ".BerkasExcelMahasiswa::KOLOM[$key]
                        .': duplikat baris '.$seen[$key][$value].'.';
                } else {
                    $seen[$key][$value] = $i;
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($rows) {
            foreach ($rows as $i => $row) {
                try {
                    $this->akun->simpan($row);
                } catch (ValidationException $e) {
                    $key = array_key_first($e->errors());
                    throw ValidationException::withMessages([
                        "baris.$i.$key" => "Baris $i, ".BerkasExcelMahasiswa::KOLOM[$key].': '.$e->errors()[$key][0],
                    ]);
                }
            }
            event(new AktivitasExcelMahasiswa('mahasiswa.diimpor', Auth::id(), count($rows), now()->toDateTimeString()));

            return count($rows);
        });
    }

    public function eksporIndividual(int $id): string
    {
        return $this->ekspor(fn () => [$this->tautan->terbitkan($id)], mahasiswaId: $id);
    }

    public function eksporAngkatan(int $angkatan): string
    {
        return $this->ekspor(fn () => $this->tautan->terbitkanAngkatan($angkatan), angkatan: $angkatan);
    }

    private function ekspor(callable $terbitkan, ?int $mahasiswaId = null, ?int $angkatan = null): string
    {
        // Commit setelah seluruh XLSX tersedia di memori, termasuk untuk penerbitan ulang.
        return DB::transaction(function () use ($terbitkan, $mahasiswaId, $angkatan) {
            $rows = $terbitkan();
            abort_if(! $rows, 422, 'Tidak ada mahasiswa yang memenuhi syarat aktivasi.');
            try {
                $bytes = $this->excel->tulis($rows);
            } catch (Throwable) {
                abort(503, 'Ekspor gagal. Penerbitan tautan dibatalkan.');
            }
            event(new AktivitasExcelMahasiswa('mahasiswa.aktivasi_diekspor', Auth::id(), count($rows),
                now()->toDateTimeString(), $mahasiswaId, $angkatan));

            return $bytes;
        });
    }
}
