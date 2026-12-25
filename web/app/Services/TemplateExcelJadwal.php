<?php

namespace App\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class TemplateExcelJadwal
{
    public const KOLOM = [
        'kode_mata_kuliah' => 'Kode Mata Kuliah',
        'kelas' => 'Kelas',
        'jenis_kegiatan' => 'Jenis Kegiatan',
        'ruangan' => 'Ruangan',
        'hari' => 'Hari',
        'jam_mulai' => 'Jam Mulai',
        'jam_selesai' => 'Jam Selesai',
    ];

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

    public const MAKSIMAL_BARIS = 300;

    private const PETUNJUK = [
        'Isi jadwal pada lembar Jadwal. Satu baris untuk satu jadwal mingguan.',
        'Gunakan kode mata kuliah dan kelas dari daftar di bawah. Untuk praktikum, kode teori maupun kode praktikum dapat digunakan.',
        'Tulis jam dalam format 24 jam WITA, misalnya 08:00.',
        'Jam selesai kuliah boleh dikosongkan karena dihitung 50 menit per SKS. Jam selesai praktikum wajib diisi.',
        'Jika satu baris salah, seluruh impor dibatalkan.',
    ];

    public function tulis(Collection $kelas, Collection $ruangans): string
    {
        $buku = new Spreadsheet;

        try {
            $this->isiLembarJadwal($buku->getActiveSheet(), $ruangans->count());
            $this->isiLembarReferensi($buku->createSheet(), $kelas, $ruangans);
            $buku->setActiveSheetIndex(0);

            return $this->simpan($buku);
        } finally {
            $buku->disconnectWorksheets();
        }
    }

    private function isiLembarJadwal(Worksheet $lembar, int $jumlahRuangan): void
    {
        $lembar->setTitle('Jadwal')->fromArray(array_values(self::KOLOM));
        $lembar->getStyle('A1:G1')->getFont()->setBold(true);
        $lembar->getStyle('A:G')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $lembar->freezePane('A2');

        foreach (['A' => 20, 'B' => 18, 'C' => 18, 'D' => 46, 'E' => 12, 'F' => 13, 'G' => 13] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }

        $this->pasangPilihan($lembar, 'C', '"Kuliah,Praktikum"');
        $this->pasangPilihan($lembar, 'E', '"'.implode(',', self::HARI).'"');
        if ($jumlahRuangan > 0) {
            $this->pasangPilihan($lembar, 'D', 'Referensi!$E$9:$E$'.(8 + $jumlahRuangan));
        }
    }

    private function isiLembarReferensi(Worksheet $lembar, Collection $kelas, Collection $ruangans): void
    {
        $lembar->setTitle('Referensi');
        foreach (self::PETUNJUK as $urutan => $petunjuk) {
            $lembar->setCellValue([1, $urutan + 1], ($urutan + 1).'. '.$petunjuk);
        }

        $lembar->fromArray(['Kode Mata Kuliah', 'Mata Kuliah', 'Kelas', null, 'Ruangan'], startCell: 'A8');
        $lembar->getStyle('A8:E8')->getFont()->setBold(true);
        foreach (['A' => 20, 'B' => 44, 'C' => 18, 'D' => 4, 'E' => 46] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }

        foreach ($kelas->values() as $urutan => $item) {
            $this->isiTeks($lembar, $urutan + 9, [1 => $item->mataKuliah->kode, 2 => $item->mataKuliah->nama, 3 => $item->nama]);
        }
        foreach ($ruangans->values() as $urutan => $ruangan) {
            $this->isiTeks($lembar, $urutan + 9, [5 => $ruangan->nama]);
        }
    }

    private function isiTeks(Worksheet $lembar, int $baris, array $nilai): void
    {
        foreach ($nilai as $kolom => $teks) {
            $lembar->setCellValueExplicit([$kolom, $baris], $teks, DataType::TYPE_STRING);
        }
    }

    private function pasangPilihan(Worksheet $lembar, string $kolom, string $sumber): void
    {
        $lembar->setDataValidation($kolom.'2:'.$kolom.(self::MAKSIMAL_BARIS + 1), (new DataValidation)
            ->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Pilihan tidak tersedia')
            ->setError('Pilih salah satu nilai dari daftar.')
            ->setFormula1($sumber));
    }

    private function simpan(Spreadsheet $buku): string
    {
        $aliran = fopen('php://memory', 'w+b');

        try {
            (new Xlsx($buku))->setPreCalculateFormulas(false)->save($aliran);
            rewind($aliran);
            $isi = stream_get_contents($aliran);
            if (blank($isi)) {
                throw new RuntimeException('Berkas Excel kosong.');
            }

            return $isi;
        } finally {
            fclose($aliran);
        }
    }
}
