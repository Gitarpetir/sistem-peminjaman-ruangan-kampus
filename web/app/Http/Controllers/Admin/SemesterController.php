<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\JadwalBentrok;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SemesterRequest;
use App\Services\SemesterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SemesterController extends Controller
{
    public function __construct(private readonly SemesterService $semester) {}

    public function index(SemesterRequest $request): JsonResponse|View
    {
        $semesters = $this->semester->daftar();
        if ($request->expectsJson()) {
            return response()->json($semesters);
        }

        $semesterAktif = $this->semester->aktif();

        return view('admin.semester.index', [
            'semesters' => $semesters,
            'semesterAktif' => $semesterAktif,
            'dampakAktif' => $this->semester->dampakPergantian($semesterAktif),
        ]);
    }

    public function create(): View
    {
        $semesterAktif = $this->semester->aktif();

        return view('admin.semester.form', [
            'semester' => null,
            'semesterAktif' => $semesterAktif,
            'dampakAktif' => $this->semester->dampakPergantian($semesterAktif),
        ]);
    }

    public function store(SemesterRequest $request): JsonResponse|RedirectResponse
    {
        $semester = $this->semester->simpan($request->validated());

        return $request->expectsJson()
            ? response()->json($semester, 201)
            : to_route('admin.semester.index')->with(
                'success',
                $semester->aktif === 1
                    ? 'Semester berhasil ditambahkan dan diaktifkan.'
                    : 'Semester berhasil ditambahkan.',
            );
    }

    public function edit(int $semester): View
    {
        return view('admin.semester.form', [
            'semester' => $this->semester->detail($semester),
            'semesterAktif' => null,
            'dampakAktif' => ['pj_aktif' => 0, 'pengajuan_menunggu' => 0],
        ]);
    }

    public function update(SemesterRequest $request, int $semester): JsonResponse|RedirectResponse
    {
        try {
            $hasil = $this->semester->simpan($request->validated(), $semester);
        } catch (JadwalBentrok $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage(), 'bentrok' => $e->bentrok], 409)
                : back()->withInput()->with(['error' => $e->getMessage(), 'bentrok' => $e->bentrok->all()]);
        } catch (HttpException $e) {
            if ($request->expectsJson() || $e->getStatusCode() !== 409) {
                throw $e;
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = 'Data semester berhasil diperbarui.';
        if ($hasil->jadwal_disesuaikan > 0) {
            $pesan .= " {$hasil->jadwal_disesuaikan} jadwal utama ikut disesuaikan.";
        }

        return $request->expectsJson()
            ? response()->json($hasil)
            : to_route('admin.semester.index')->with('success', $pesan);
    }

    public function aktifkan(SemesterRequest $request, int $semester): JsonResponse|RedirectResponse
    {
        $periksaSemesterLama = $request->exists('semester_aktif_id');
        $semesterLamaId = $request->validated('semester_aktif_id');

        try {
            $hasil = $this->semester->aktifkan(
                $semester,
                $semesterLamaId !== null ? (int) $semesterLamaId : null,
                $periksaSemesterLama,
            );
        } catch (HttpException $e) {
            if ($request->expectsJson() || ! in_array($e->getStatusCode(), [409, 503], true)) {
                throw $e;
            }

            return back()->with('error', $e->getMessage() ?: 'Semester aktif tidak dapat diubah.');
        }

        return $request->expectsJson()
            ? response()->json($hasil)
            : to_route('admin.semester.index')->with(
                'success',
                'Semester '.ucfirst($hasil->jenis).' '.$hasil->tahun_akademik.' kini aktif.',
            );
    }
}
