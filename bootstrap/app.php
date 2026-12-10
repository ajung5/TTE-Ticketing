<?php

use App\Http\Middleware\ErrorDiagnostics;
use App\Http\Middleware\RestrictLeaderAccess;
use App\Support\ErrorPages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tidak menggunakan Sanctum; autentikasi web memakai session Laravel.
        $middleware->trustProxies(at: '*');
        $middleware->prepend(ErrorDiagnostics::class);
        $middleware->web(append: [RestrictLeaderAccess::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request): Response {
            return ErrorPages::finish(ErrorPages::exception($response, $request, $exception), $request);
        });
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->create();
