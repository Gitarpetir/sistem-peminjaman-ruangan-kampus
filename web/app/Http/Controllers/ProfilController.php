<?php

namespace App\Http\Controllers;

use App\Http\Requests\KataSandiRequest;
use App\Services\ProfilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function __construct(private readonly ProfilService $profil) {}

    public function index(Request $request): View
    {
        return view('profil.index', ['data' => $this->profil->data($request->user())]);
    }

    public function kataSandi(KataSandiRequest $request): RedirectResponse
    {
        $this->profil->gantiKataSandi($request->user(), $request->validated('current_password'), $request->validated('password'));
        $request->session()->regenerate();

        return to_route('profil.index')->with('success', 'Kata sandi diganti. Perangkat lain sudah dikeluarkan.');
    }
}
