<?php

use App\Shared\Http\Middleware\AssignRequestId;
use App\Shared\Http\Middleware\ForceJsonResponse;
use App\Shared\Http\Middleware\SecurityHeaders;
use App\Shared\Http\Problems\ProblemRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Liveness only (no dependency checks). Readiness lives at /api/v1/health.
        health: '/up',
        // Every API route is versioned. There is no unversioned API (ADR-0003).
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        $middleware->api(prepend: [ForceJsonResponse::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // One error shape for every failure: RFC 9457 problem+json.
        $exceptions->shouldRenderJsonWhen(static fn () => true);
        ProblemRenderer::register($exceptions);
    })->create();
