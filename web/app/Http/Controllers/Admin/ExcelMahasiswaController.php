<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExcelMahasiswaRequest;
use App\Services\ExcelMahasiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ExcelMahasiswaController extends Controller
{
    public function __construct(private readonly ExcelMahasiswaService $excel) {}

    public function template(): Response
    {
        return $this->unduh($this->excel->template(), 'template-mahasiswa.xlsx');
    }

    public function impor(ExcelMahasiswaRequest $request): JsonResponse|RedirectResponse
    {
        $jumlah = $this->excel->impor($request->file('file'));

        return $request->expectsJson() ? response()->json(['jumlah' => $jumlah], 201)
            : to_route('admin.mahasiswa.index')->with('success', "$jumlah mahasiswa berhasil diimpor. Terbitkan tautan aktivasi secara terpisah.");
    }

    public function individual(int $mahasiswa): Response|RedirectResponse
    {
        return $this->ekspor(fn () => $this->excel->eksporIndividual($mahasiswa), 'aktivasi-mahasiswa.xlsx');
    }

    public function angkatan(ExcelMahasiswaRequest $request): Response|RedirectResponse
    {
        return $this->ekspor(fn () => $this->excel->eksporAngkatan($request->integer('angkatan')), 'aktivasi-angkatan.xlsx');
    }

    private function ekspor(callable $terbitkan, string $nama): Response|RedirectResponse
    {
        try {
            return $this->unduh($terbitkan(), $nama);
        } catch (HttpException $e) {
            if (request()->expectsJson() || ! in_array($e->getStatusCode(), [422, 503], true)) {
                throw $e;
            }

            return back()->with('error', $e->getStatusCode() === 422
                ? 'Tidak ada mahasiswa yang memenuhi syarat aktivasi.'
                : 'Ekspor gagal. Penerbitan tautan dibatalkan.');
        }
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
