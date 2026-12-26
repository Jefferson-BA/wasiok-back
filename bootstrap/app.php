<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->dontReportWhen(
            fn (Throwable $exception): bool => $exception instanceof QueryException && request()->is('api/v1/*documents*'),
        );
        $exceptions->render(function (QueryException $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/v1/*documents*')) {
                return null;
            }

            return response()->json(['code' => 'DOCUMENT_STORAGE_UNAVAILABLE', 'message' => 'No se pudo procesar el documento.'], 503);
        });
    })->create();
