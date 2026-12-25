<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DosenRequest;
use App\Services\AkunDosenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function __construct(private readonly AkunDosenService $akun) {}

    public function index(DosenRequest $request): JsonResponse|View
    {
        $filter = $request->safe()->except('page');
        $dosen = $this->akun->daftar($filter);

        return $request->expectsJson() ? response()->json($dosen) : view('admin.dosen.index', compact('dosen', 'filter'));
    }

    public function create(): View
    {
        return view('admin.dosen.form', ['dosen' => null]);
    }

    public function edit(int $dosen): View
    {
        return view('admin.dosen.form', ['dosen' => $this->akun->detail($dosen)]);
    }

    public function editPassword(int $dosen): View
    {
        return view('admin.dosen.form', ['dosen' => $this->akun->detail($dosen), 'ubahSandi' => true]);
    }

    public function store(DosenRequest $request): JsonResponse|RedirectResponse
    {
        $data = $this->akun->simpan($request->validated());

        return $request->expectsJson() ? response()->json($data, 201)
            : to_route('admin.dosen.index')->with('success', 'Dosen berhasil ditambahkan.');
    }

    public function update(DosenRequest $request, int $dosen): JsonResponse|RedirectResponse
    {
        $data = $this->akun->simpan($request->validated(), $dosen);

        return $request->expectsJson() ? response()->json($data)
            : to_route('admin.dosen.index')->with('success', 'Data dosen berhasil diperbarui.');
    }

    public function password(DosenRequest $request, int $dosen): JsonResponse|RedirectResponse
    {
        $data = $this->akun->ubahPassword($dosen, $request->validated('password'));

        return $request->expectsJson() ? response()->json($data)
            : to_route('admin.dosen.index')->with('success', 'Kata sandi dosen berhasil diubah.');
    }

    public function status(DosenRequest $request, int $dosen): JsonResponse|RedirectResponse
    {
        $data = $this->akun->ubahStatus($dosen, $request->boolean('is_active'));

        return $request->expectsJson() ? response()->json($data)
            : back()->with('success', $data['is_active'] ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }
}
