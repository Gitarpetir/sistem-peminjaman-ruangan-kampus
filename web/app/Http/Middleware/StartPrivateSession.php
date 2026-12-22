<?php

namespace App\Http\Middleware;

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;

class StartPrivateSession extends StartSession
{
    public function __construct(SessionManager $manager)
    {
        parent::__construct($manager, fn () => app(Factory::class));
    }

    protected function storeCurrentUrl($request, $session): void
    {
        // Laravel biasanya menyimpan URL GET lengkap, termasuk token, dalam sesi.
        if (! $request->routeIs('password.setup')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
