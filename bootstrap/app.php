<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind the server's reverse proxy, which terminates HTTPS; the app's own port is never published
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The dashboard doesn't send "Accept: application/json", yet it needs JSON from the API, and a 401 rather
        // than a redirect to the site's sign-in page when its token has expired (it then shows its own).
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api', 'api/*') || $request->expectsJson());
    })->create();
