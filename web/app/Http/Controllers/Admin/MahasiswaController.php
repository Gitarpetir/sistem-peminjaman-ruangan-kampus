<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Services\AkunMahasiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function __construct(private readonly AkunMahasiswaService $akun) {}

    public function index(MahasiswaRequest $request): JsonResponse|View
    {
        $filter = $request->safe()->except('page');
        $mahasiswa = $this->akun->daftar($filter);

        return $request->expectsJson() ? response()->json($mahasiswa) : view('admin.mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'filter' => $filter,
            'angkatan' => $this->akun->angkatan(),
            'belumAktivasi' => $this->akun->belumAktivasi(),
        ]);
    }

    public function create(): View
    {
        return view('admin.mahasiswa.form', ['mahasiswa' => null]);
    }

    public function edit(int $mahasiswa): View
    {
        return view('admin.mahasiswa.form', ['mahasiswa' => $this->akun->detail($mahasiswa)]);
    }

    public function store(MahasiswaRequest $request): JsonResponse|RedirectResponse
    {
        $data = $this->akun->simpan($request->validated());

        return $request->expectsJson() ? response()->json($data, 201)
            : to_route('admin.mahasiswa.index')->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    public function update(MahasiswaRequest $request, int $mahasiswa): JsonResponse|RedirectResponse
    {
        $data = $this->akun->simpan($request->validated(), $mahasiswa);

        return $request->expectsJson() ? response()->json($data)
            : to_route('admin.mahasiswa.index')->with('success', 'Data mahasiswa berhasil diperbarui.');
    }

    public function status(MahasiswaRequest $request, int $mahasiswa): JsonResponse|RedirectResponse
    {
        $data = $this->akun->ubahStatus($mahasiswa, $request->boolean('is_active'));

        return $request->expectsJson() ? response()->json($data)
            : back()->with('success', $data['is_active'] ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }
}
