<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RuanganMasihDigunakan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RuanganRequest;
use App\Http\Requests\FilterRuanganRequest;
use App\Models\Ruangan;
use App\Services\DampakPenonaktifanService;
use App\Services\RuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(private readonly RuanganService $ruangan) {}

    public function index(FilterRuanganRequest $request): JsonResponse|View
    {
        $filter = $request->validated();
        $ruangans = $this->ruangan->daftar($filter);

        if ($request->expectsJson()) {
            return response()->json($ruangans);
        }

        return $this->tampilkanJikaTersedia('admin.ruangan.index', [
            'ruangans' => $ruangans,
            'filter' => $filter,
            'daftarFasilitas' => $this->ruangan->daftarFasilitas(),
        ]);
    }

    public function create(): View
    {
        return $this->formulir();
    }

    public function edit(int $ruangan): View
    {
        return $this->formulir($this->ruangan->detail($ruangan));
    }

    public function store(RuanganRequest $request): JsonResponse|RedirectResponse
    {
        $ruangan = $this->ruangan->tambah($request->validated());

        return $this->berhasil($request, $ruangan, 'Ruangan berhasil ditambahkan.', 201);
    }

    public function update(RuanganRequest $request, int $ruangan): JsonResponse|RedirectResponse
    {
        $hasil = $this->ruangan->ubah($ruangan, $request->validated());

        return $this->berhasil($request, $hasil, 'Data ruangan berhasil diperbarui.');
    }

    public function konfirmasiNonaktif(Request $request, DampakPenonaktifanService $dampak, int $ruangan): JsonResponse|View
    {
        $data = [
            'ruangan' => $this->ruangan->detail($ruangan),
            'dampak' => $dampak->periksa($ruangan),
        ];

        return $request->expectsJson()
            ? response()->json($data)
            : $this->tampilkanJikaTersedia('admin.ruangan.konfirmasi-nonaktif', $data);
    }

    public function status(RuanganRequest $request, int $ruangan): JsonResponse|RedirectResponse
    {
        if ($request->boolean('is_aktif')) {
            return $this->berhasil($request, $this->ruangan->aktifkan($ruangan), 'Ruangan berhasil diaktifkan.');
        }

        try {
            return $this->berhasil($request, $this->ruangan->nonaktifkan($ruangan), 'Ruangan berhasil dinonaktifkan.');
        } catch (RuanganMasihDigunakan $exception) {
            return $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage(), 'dampak' => $exception->dampak], 409)
                : to_route('admin.ruangan.konfirmasi-nonaktif', $ruangan)->with('error', $exception->getMessage());
        }
    }

    private function formulir(?Ruangan $ruangan = null): View
    {
        return $this->tampilkanJikaTersedia('admin.ruangan.form', [
            'ruangan' => $ruangan,
            'daftarFasilitas' => $this->ruangan->daftarFasilitas(),
        ]);
    }

    private function berhasil(Request $request, Ruangan $ruangan, string $pesan, int $status = 200): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json($ruangan, $status)
            : to_route('admin.ruangan.index')->with('success', $pesan);
    }

    private function tampilkanJikaTersedia(string $view, array $data): View
    {
        abort_unless(view()->exists($view), 404);

        return view($view, $data);
    }
}
