<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use SensitiveParameter;
use Throwable;
use ZipArchive;

class BerkasExcelMahasiswa
{
    public const KOLOM = ['nim' => 'NIM', 'nama' => 'Nama', 'email' => 'Email', 'angkatan' => 'Angkatan'];

    private const REKAP = ['NIM', 'Nama', 'Tautan Atur Kata Sandi', 'Status'];

    // Unggahan maksimal 2 MiB, isi ZIP 8 MiB, satu lembar dengan 1.000 baris di bawah header.
    private const MAX_ROWS = 1000;

    public function tulis(#[SensitiveParameter] ?array $rekap = null): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($rekap === null ? 'Mahasiswa' : 'Aktivasi');
        $headers = $rekap === null ? array_values(self::KOLOM) : self::REKAP;
        $sheet->fromArray($headers);
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (['A' => 32, 'B' => 36, 'C' => $rekap === null ? 42 : 80, 'D' => 24] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $stream = fopen('php://memory', 'w+b');
        try {
            foreach ($rekap ?? [] as $i => $row) {
                foreach ($headers as $j => $header) {
                    $sheet->setCellValueExplicit([$j + 1, $i + 2], (string) $row[$header], DataType::TYPE_STRING);
                }
            }
            (new Writer($book))->setPreCalculateFormulas(false)->save($stream);
            rewind($stream);
            $bytes = stream_get_contents($stream);
            if ($bytes === false || $bytes === '') {
                throw new \RuntimeException('Berkas Excel kosong.');
            }

            return $bytes;
        } finally {
            fclose($stream);
            $book->disconnectWorksheets();
        }
    }

    private function periksaArsip(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['file' => 'Berkas .xlsx tidak valid.']);
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 8 * 1024 * 1024) {
                    throw ValidationException::withMessages(['file' => 'Isi berkas Excel melebihi 8 MiB.']);
                }
            }
            $types = $zip->getFromName('[Content_Types].xml');
            if (! $types || ! str_contains($types, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml')
                || $zip->locateName('xl/vbaProject.bin', ZipArchive::FL_NOCASE) !== false) {
                throw ValidationException::withMessages(['file' => 'Gunakan buku kerja .xlsx tanpa makro.']);
            }
        } finally {
            $zip->close();
        }
    }

    public function baca(string $path): array
    {
        $this->periksaArsip($path);
        $reader = (new Reader)->setReadDataOnly(true)->setReadEmptyCells(false)->setAllowExternalImages(false);
        try {
            $info = $reader->listWorksheetInfo($path);
            if (count($info) !== 1 || $info[0]['totalRows'] > self::MAX_ROWS + 1 || $info[0]['totalColumns'] > 4) {
                throw ValidationException::withMessages(['file' => 'Gunakan satu lembar, empat kolom dan maksimal 1.000 baris data.']);
            }
            $book = $reader->load($path);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca sebagai .xlsx.']);
        }

        try {
            $sheet = $book->getSheet(0);
            $last = $sheet->getHighestDataRow();
            if ($last > self::MAX_ROWS + 1 || $sheet->getHighestDataColumn() !== 'D') {
                throw ValidationException::withMessages(['file' => 'Gunakan template empat kolom dan maksimal 1.000 baris data.']);
            }
            $rows = $errors = [];
            for ($i = 1; $i <= $last; $i++) {
                $row = [];
                $j = 1;
                foreach (self::KOLOM as $key => $label) {
                    $cell = $sheet->getCell([$j++, $i]);
                    $value = $cell->getValue();
                    $row[$key] = is_string($value) ? trim($value) : $value;
                    if ($cell->isFormula() || $cell->getDataType() === DataType::TYPE_ERROR) {
                        $errors["baris.$i.$key"] = "Baris $i, $label: formula atau kesalahan Excel tidak diizinkan.";
                    } elseif ($i === 1 && $row[$key] !== $label) {
                        $errors["baris.1.$key"] = 'Baris 1, kolom '.$cell->getColumn().": gunakan header $label.";
                    }
                }
                if ($i > 1 && array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                    $rows[$i] = $row;
                }
            }
            if ($errors || ! $rows) {
                throw ValidationException::withMessages($errors ?: ['file' => 'Tidak ada data mahasiswa.']);
            }

            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }
}
