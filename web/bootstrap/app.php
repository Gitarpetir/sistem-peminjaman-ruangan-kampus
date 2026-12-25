<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SelesaikanPeminjamanBerakhir;
use App\Http\Middleware\StartPrivateSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::group([], base_path('routes/pembaruan.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(
            append: [SelesaikanPeminjamanBerakhir::class],
            replace: [StartSession::class => StartPrivateSession::class],
        );
        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'role' => EnsureUserHasRole::class,
        ]);
        $middleware->redirectUsersTo('/');
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('token');
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 410 && $request->routeIs('password.setup', 'password.setup.store') && ! $request->expectsJson()) {
                return response()->view('auth.setup-password', ['tokenValid' => false], 410, [
                    'Cache-Control' => 'no-store, private',
                    'Referrer-Policy' => 'no-referrer',
                ]);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
