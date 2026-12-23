<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Services\KelasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KelasController extends Controller
{
    public function __construct(private readonly KelasService $kelas) {}

    public function index(KelasRequest $request): JsonResponse|View
    {
        $filter = $request->validated();
        $kelas = $this->kelas->daftar($filter);

        if ($request->expectsJson()) {
            return response()->json($kelas);
        }

        return view('admin.kelas.index', [
            'kelasList' => $kelas,
            'filter' => $filter,
            ...$this->kelas->pilihan(),
        ]);
    }

    public function create(Request $request): View
    {
        $pilihan = $this->kelas->pilihan();
        $defaultSemesterId = $request->integer('semester_id')
            ?: $pilihan['semesters']->firstWhere('aktif', 1)?->id;

        return view('admin.kelas.form', [
            'kelas' => null,
            'defaultSemesterId' => $defaultSemesterId,
            ...$pilihan,
        ]);
    }

    public function store(KelasRequest $request): JsonResponse|RedirectResponse
    {
        $kelas = $this->kelas->simpan($request->validated());

        return $request->expectsJson()
            ? response()->json($kelas, 201)
            : to_route('admin.kelas.index', ['semester_id' => $kelas->semester_id])
                ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(int $kelas): View
    {
        return view('admin.kelas.form', [
            'kelas' => $this->kelas->detail($kelas),
            'defaultSemesterId' => null,
            ...$this->kelas->pilihan(),
        ]);
    }

    public function update(KelasRequest $request, int $kelas): JsonResponse|RedirectResponse
    {
        try {
            $hasil = $this->kelas->simpan($request->validated(), $kelas);
        } catch (HttpException $e) {
            if ($request->expectsJson() || $e->getStatusCode() !== 409) {
                throw $e;
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return $request->expectsJson()
            ? response()->json($hasil)
            : to_route('admin.kelas.index', ['semester_id' => $hasil->semester_id])
                ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Request $request, int $kelas): JsonResponse|RedirectResponse
    {
        try {
            $this->kelas->hapus($kelas);
        } catch (HttpException $e) {
            if ($request->expectsJson() || $e->getStatusCode() !== 409) {
                throw $e;
            }

            return back()->with('error', $e->getMessage() ?: 'Kelas tidak dapat dihapus.');
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'dihapus'])
            : back()->with('success', 'Kelas berhasil dihapus.');
    }
}
