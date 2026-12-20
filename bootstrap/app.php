<?php

use App\Http\Middleware\EnsureAccountRole;
use App\Http\Middleware\EnsureAdminApiAccess;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'account.role' => EnsureAccountRole::class,
            'admin.api' => EnsureAdminApiAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle CSRF token mismatch - redirect to login
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->is('admin/*')) {
                return redirect()->route('admin.login')->with('error', 'Sesi login kamu expired, silakan login lagi.');
            }

            return redirect()->route('login')->with('error', 'Sesi login kamu expired, silakan login lagi.');
        });
    })->create();
