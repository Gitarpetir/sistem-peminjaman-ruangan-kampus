<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

class PembacaExcel
{
    private const UKURAN_ISI_MAKSIMAL = 8 * 1024 * 1024;

    private const JENIS_BERKAS = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';

    public function baca(string $path, array $kolom, int $maksimalBaris, string $pesanKosong, int $maksimalLembar = 1): array
    {
        $this->periksaArsip($path);
        $buku = $this->muat($path, count($kolom), $maksimalBaris, $maksimalLembar);

        try {
            return $this->ambilBaris($buku->getSheet(0), $kolom, $maksimalBaris, $pesanKosong);
        } finally {
            $buku->disconnectWorksheets();
        }
    }

    private function periksaArsip(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->tolak('Berkas .xlsx tidak valid.');
        }

        try {
            $ukuran = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $ukuran += $zip->statIndex($i)['size'];
                if ($ukuran > self::UKURAN_ISI_MAKSIMAL) {
                    $this->tolak('Isi berkas Excel melebihi 8 MiB.');
                }
            }

            $jenis = $zip->getFromName('[Content_Types].xml');
            $punyaMakro = $zip->locateName('xl/vbaProject.bin', ZipArchive::FL_NOCASE) !== false;
            if (! $jenis || ! str_contains($jenis, self::JENIS_BERKAS) || $punyaMakro) {
                $this->tolak('Gunakan buku kerja .xlsx tanpa makro.');
            }
        } finally {
            $zip->close();
        }
    }

    private function muat(string $path, int $jumlahKolom, int $maksimalBaris, int $maksimalLembar): Spreadsheet
    {
        $pembaca = (new Xlsx)->setReadDataOnly(true)->setReadEmptyCells(false)->setAllowExternalImages(false);

        try {
            $lembar = $pembaca->listWorksheetInfo($path);
            $ukuranSesuai = $lembar !== []
                && count($lembar) <= $maksimalLembar
                && $lembar[0]['totalRows'] <= $maksimalBaris + 1
                && $lembar[0]['totalColumns'] <= $jumlahKolom;

            if (! $ukuranSesuai) {
                $this->tolakUkuran($jumlahKolom, $maksimalBaris);
            }

            return $pembaca->setLoadSheetsOnly([$lembar[0]['worksheetName']])->load($path);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->tolak('Berkas tidak dapat dibaca sebagai .xlsx.');
        }
    }

    private function ambilBaris(Worksheet $lembar, array $kolom, int $maksimalBaris, string $pesanKosong): array
    {
        $barisTerakhir = $lembar->getHighestDataRow();
        if ($barisTerakhir > $maksimalBaris + 1 || $lembar->getHighestDataColumn() !== Coordinate::stringFromColumnIndex(count($kolom))) {
            $this->tolakUkuran(count($kolom), $maksimalBaris);
        }

        $hasil = $kesalahan = [];
        for ($nomor = 1; $nomor <= $barisTerakhir; $nomor++) {
            $baris = [];
            foreach (array_keys($kolom) as $urutan => $kunci) {
                $sel = $lembar->getCell([$urutan + 1, $nomor]);
                $nilai = $sel->getValue();
                $baris[$kunci] = is_string($nilai) ? trim($nilai) : $nilai;

                if ($sel->isFormula() || $sel->getDataType() === DataType::TYPE_ERROR) {
                    $kesalahan["baris.$nomor.$kunci"] = "Baris $nomor, {$kolom[$kunci]}: formula atau kesalahan Excel tidak diizinkan.";
                } elseif ($nomor === 1 && $baris[$kunci] !== $kolom[$kunci]) {
                    $kesalahan["baris.1.$kunci"] = "Baris 1, kolom {$sel->getColumn()}: gunakan header {$kolom[$kunci]}.";
                }
            }

            if ($nomor > 1 && array_filter($baris, filled(...)) !== []) {
                $hasil[$nomor] = $baris;
            }
        }

        if ($kesalahan !== [] || $hasil === []) {
            throw ValidationException::withMessages($kesalahan ?: ['file' => $pesanKosong]);
        }

        return $hasil;
    }

    private function tolakUkuran(int $jumlahKolom, int $maksimalBaris): never
    {
        $this->tolak("Gunakan template dengan $jumlahKolom kolom dan maksimal ".number_format($maksimalBaris, 0, ',', '.').' baris data.');
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
