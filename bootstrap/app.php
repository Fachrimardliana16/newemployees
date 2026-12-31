<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', (string) $proxies)));
        }

        $middleware->alias([
            'check.role' => \App\Http\Middleware\CheckUserRole::class,
            'panel.access' => \App\Http\Middleware\EnsurePanelAccess::class,
            'panel.role' => \App\Http\Middleware\EnsurePanelRole::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'iclock/*',
        ]);

        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('mobile/*') || $request->is('mobile')) {
                return route('mobile.login');
            }
            if ($request->is('panel/*') || $request->is('panel')) {
                return route('panel.login');
            }
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
