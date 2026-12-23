<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\JadwalBentrok;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalRequest;
use App\Models\JadwalUtama;
use App\Services\JadwalUtamaService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class JadwalController extends Controller
{
    public function __construct(private readonly JadwalUtamaService $jadwal) {}

    public function index(JadwalRequest $request): JsonResponse|View
    {
        $filter = $request->safe()->except('page');
        $jadwals = $this->jadwal->daftar($filter);

        if ($request->expectsJson()) {
            return response()->json($jadwals);
        }

        return $this->tampilkanJikaTersedia('admin.jadwal.index', [
            'jadwals' => $jadwals,
            'filter' => $filter,
            ...$this->jadwal->pilihanFilter(),
        ]);
    }

    public function create(): View
    {
        return $this->formulir();
    }

    public function edit(int $jadwal): View
    {
        return $this->formulir($this->jadwal->detail($jadwal));
    }

    public function store(JadwalRequest $request): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, function () use ($request) {
            $jadwal = $this->jadwal->tambah($request->validated());

            return $request->expectsJson()
                ? response()->json($jadwal, 201)
                : $this->kembaliKeDaftar('Jadwal berhasil ditambahkan.');
        });
    }

    public function update(JadwalRequest $request, int $jadwal): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, function () use ($request, $jadwal) {
            $hasil = $this->jadwal->ubah($jadwal, $request->validated());

            return $request->expectsJson()
                ? response()->json($hasil)
                : $this->kembaliKeDaftar('Jadwal berhasil diperbarui.');
        });
    }

    public function destroy(Request $request, int $jadwal): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, function () use ($request, $jadwal) {
            $this->jadwal->hapus($jadwal);

            return $request->expectsJson()
                ? response()->json(['status' => 'dihapus'])
                : $this->kembaliKeDaftar('Jadwal berhasil dihapus.');
        });
    }

    private function jalankan(Request $request, Closure $aksi): JsonResponse|RedirectResponse
    {
        try {
            return $aksi();
        } catch (JadwalBentrok $exception) {
            return $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage(), 'bentrok' => $exception->bentrok], 409)
                : back()->withInput()->with(['error' => $exception->getMessage(), 'bentrok' => $exception->bentrok->all()]);
        } catch (HttpException $exception) {
            if ($request->expectsJson() || $exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    private function formulir(?JadwalUtama $jadwal = null): View
    {
        return $this->tampilkanJikaTersedia('admin.jadwal.form', [
            'jadwal' => $jadwal,
            ...$this->jadwal->pilihanFormulir(),
        ]);
    }

    private function kembaliKeDaftar(string $pesan): RedirectResponse
    {
        return to_route('admin.jadwal.index')->with('success', $pesan);
    }

    private function tampilkanJikaTersedia(string $view, array $data): View
    {
        abort_unless(view()->exists($view), 404);

        return view($view, $data);
    }
}
