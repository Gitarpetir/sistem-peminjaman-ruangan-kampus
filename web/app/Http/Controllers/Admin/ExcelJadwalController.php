<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExcelJadwalRequest;
use App\Services\ImporJadwalService;
use App\Services\TemplateExcelJadwal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExcelJadwalController extends Controller
{
    private const VIEW = 'admin.jadwal.impor';

    public function __construct(private readonly ImporJadwalService $impor) {}

    public function create(): View
    {
        abort_unless(view()->exists(self::VIEW), 404);

        return view(self::VIEW, [
            'semesters' => $this->impor->daftarSemester(),
            'kolom' => TemplateExcelJadwal::KOLOM,
            'maksimalBaris' => TemplateExcelJadwal::MAKSIMAL_BARIS,
        ]);
    }

    public function template(ExcelJadwalRequest $request): Response
    {
        return response($this->impor->buatTemplate($request->integer('semester_id') ?: null), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-jadwal.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(ExcelJadwalRequest $request): JsonResponse|RedirectResponse
    {
        $semesterId = $request->integer('semester_id');
        $jumlah = $this->impor->impor($request->file('file'), $semesterId);

        return $request->expectsJson()
            ? response()->json(['jumlah' => $jumlah], 201)
            : to_route('admin.jadwal.index', ['semester_id' => $semesterId])->with('success', "$jumlah jadwal berhasil diimpor.");
    }
}
