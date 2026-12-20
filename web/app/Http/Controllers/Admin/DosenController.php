<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DosenRequest;
use App\Services\AkunDosenService;
use Illuminate\Http\JsonResponse;

class DosenController extends Controller
{
    public function __construct(private readonly AkunDosenService $akun) {}

    public function index(DosenRequest $request): JsonResponse
    {
        return response()->json($this->akun->daftar($request->validated()));
    }

    public function store(DosenRequest $request): JsonResponse
    {
        return response()->json($this->akun->simpan($request->validated()), 201);
    }

    public function update(DosenRequest $request, int $dosen): JsonResponse
    {
        return response()->json($this->akun->simpan($request->validated(), $dosen));
    }

    public function password(DosenRequest $request, int $dosen): JsonResponse
    {
        return response()->json($this->akun->ubahPassword($dosen, $request->validated('password')));
    }

    public function status(DosenRequest $request, int $dosen): JsonResponse
    {
        return response()->json($this->akun->ubahStatus($dosen, $request->boolean('is_active')));
    }
}
