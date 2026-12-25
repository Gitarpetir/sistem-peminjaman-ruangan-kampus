<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\KontakAdminRequest;
use App\Services\KontakAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KontakAdminController extends Controller
{
    public function __construct(private readonly KontakAdminService $kontak) {}

    public function index(Request $request): View
    {
        return view('mahasiswa.kontak-admin.index', [
            'daftar' => $this->kontak->milik($request->user()),
            'kelas' => $this->kontak->pilihanKelas(),
        ]);
    }

    public function store(KontakAdminRequest $request): RedirectResponse
    {
        $this->kontak->kirim($request->validated());

        return to_route('mahasiswa.kontak-admin.index')->with('success', 'Pesan terkirim. Balasannya masuk ke notifikasimu.');
    }
}
