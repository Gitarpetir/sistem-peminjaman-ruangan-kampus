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

        if ($request->expectsJson()) {
            return response()->json($this->jadwal->daftar($filter));
        }

        $pilihan = $this->jadwal->pilihanFilter();
        $filter['semester_id'] ??= $pilihan['semesters']->first()?->id;

        return view('admin.jadwal.index', [
            'jadwals' => $this->jadwal->daftar($filter),
            'filter' => $filter,
            ...$pilihan,
        ]);
    }

    public function create(): View
    {
        return $this->formulir();
    }

    public function edit(int $jadwal): View|RedirectResponse
    {
        $terbaru = $this->jadwal->versiTerbaru($jadwal);
        if ($terbaru->id !== $jadwal) {
            return to_route('admin.jadwal.edit', $terbaru);
        }

        return $this->formulir($this->jadwal->detail($jadwal));
    }

    public function pratinjau(JadwalRequest $request): JsonResponse
    {
        $hasil = $this->jadwal->pratinjau($request->validated());

        return response()->json([
            'jam_selesai' => str_replace(':', '.', substr($hasil['jadwal']->jam_selesai, 0, 5)),
            'status' => $hasil['status'],
            'bisa_disimpan' => $hasil['bisa_disimpan'],
            'isi' => view('admin.jadwal.pratinjau', $hasil)->render(),
        ]);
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
        return view('admin.jadwal.form', [
            'jadwal' => $jadwal,
            'bisaGantiKelas' => ! $jadwal || $this->jadwal->bisaGantiKelas($jadwal),
            ...$this->jadwal->pilihanFormulir(),
        ]);
    }

    private function kembaliKeDaftar(string $pesan): RedirectResponse
    {
        return to_route('admin.jadwal.index')->with('success', $pesan);
    }
}
