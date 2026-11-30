<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
  
->withMiddleware(function (Middleware $middleware): void {
    // Hanya proxy internal yang dipercaya (Caddy di jaringan Docker 172.16/12).
    // '*' membuat X-Forwarded-For dari klien langsung dipakai sebagai IP audit
    // dan melewati rate limit.
    $middleware->trustProxies(
        at: array_map('trim', explode(',', (string) env(
            'TRUSTED_PROXIES',
            '172.16.0.0/12,10.0.0.0/8'
        ))),
        headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO
    );

    $middleware->alias([
        'role' => \App\Http\Middleware\RoleMiddleware::class,
    ]);

    $middleware->append([
        \App\Http\Middleware\SecurityHeaders::class,
        \App\Http\Middleware\PreventBackHistory::class,
    ]);
})

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
