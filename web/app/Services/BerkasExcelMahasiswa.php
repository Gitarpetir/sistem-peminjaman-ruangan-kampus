<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use SensitiveParameter;

class BerkasExcelMahasiswa
{
    public const KOLOM = ['nim' => 'NIM', 'nama' => 'Nama', 'email' => 'Email', 'angkatan' => 'Angkatan'];

    private const REKAP = ['NIM', 'Nama', 'Tautan Atur Kata Sandi', 'Status'];

    // Unggahan maksimal 2 MiB, isi ZIP 8 MiB, satu lembar dengan 1.000 baris di bawah header.
    private const MAX_ROWS = 1000;

    public function __construct(private readonly PembacaExcel $pembaca) {}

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

    public function baca(string $path): array
    {
        return $this->pembaca->baca($path, self::KOLOM, self::MAX_ROWS, 'Tidak ada data mahasiswa.');
    }
}
