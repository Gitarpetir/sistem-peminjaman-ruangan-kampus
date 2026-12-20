<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExcelMahasiswaRequest;
use App\Services\ExcelMahasiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use SensitiveParameter;

class ExcelMahasiswaController extends Controller
{
    public function __construct(private readonly ExcelMahasiswaService $excel) {}

    public function template(): Response
    {
        return $this->unduh($this->excel->template(), 'template-mahasiswa.xlsx');
    }

    public function impor(ExcelMahasiswaRequest $request): JsonResponse
    {
        return response()->json(['jumlah' => $this->excel->impor($request->file('file'))], 201);
    }

    public function individual(int $mahasiswa): Response
    {
        return $this->unduh($this->excel->eksporIndividual($mahasiswa), 'aktivasi-mahasiswa.xlsx');
    }

    public function angkatan(ExcelMahasiswaRequest $request): Response
    {
        return $this->unduh($this->excel->eksporAngkatan($request->integer('angkatan')), 'aktivasi-angkatan.xlsx');
    }

    private function unduh(#[SensitiveParameter] string $bytes, string $nama): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
