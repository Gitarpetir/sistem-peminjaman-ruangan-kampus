<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function create(): View
    {
        abort_unless(view()->exists('auth.login'), 503);

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->login(
            $request->validated('username'),
            $request->validated('password'),
            (string) $request->ip(),
        );
        $request->session()->put('sambut', Str::before($request->user()->name, ' '));

        return $this->home($request);
    }

    public function home(Request $request): RedirectResponse
    {
        $route = $this->auth->homeRoute($request->user());
        if (! Route::has($route)) {
            $this->auth->logout($request->session());
            abort(503);
        }

        return to_route($route);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout($request->session());

        return to_route('login');
    }
}
