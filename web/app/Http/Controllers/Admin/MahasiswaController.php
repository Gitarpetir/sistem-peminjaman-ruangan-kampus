<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Services\AkunMahasiswaService;
use Illuminate\Http\JsonResponse;

class MahasiswaController extends Controller
{
    public function __construct(private readonly AkunMahasiswaService $akun) {}

    public function index(MahasiswaRequest $request): JsonResponse
    {
        return response()->json($this->akun->daftar($request->validated()));
    }

    public function store(MahasiswaRequest $request): JsonResponse
    {
        return response()->json($this->akun->simpan($request->validated()), 201);
    }

    public function update(MahasiswaRequest $request, int $mahasiswa): JsonResponse
    {
        return response()->json($this->akun->simpan($request->validated(), $mahasiswa));
    }

    public function status(MahasiswaRequest $request, int $mahasiswa): JsonResponse
    {
        return response()->json($this->akun->ubahStatus($mahasiswa, $request->boolean('is_active')));
    }
}
