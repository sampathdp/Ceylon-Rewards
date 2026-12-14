<?php

use App\Shared\Http\Middleware\AssignRequestId;
use App\Shared\Http\Middleware\AuthenticateCustomer;
use App\Shared\Http\Middleware\CustomerSurface;
use App\Shared\Http\Middleware\EnforceAdminSessionLifetime;
use App\Shared\Http\Middleware\EnsureEmailIsVerified;
use App\Shared\Http\Middleware\ForceJsonResponse;
use App\Shared\Http\Middleware\LogApiRequest;
use App\Shared\Http\Middleware\NoStore;
use App\Shared\Http\Middleware\RequireAdminMfa;
use App\Shared\Http\Middleware\SecurityHeaders;
use App\Shared\Http\Middleware\SurfaceSession;
use App\Shared\Http\Middleware\VerifyCsrfToken;
use App\Shared\Http\Middleware\WrapSuccessEnvelope;
use App\Shared\Http\Problems\ProblemRenderer;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Liveness only (no dependency checks). Readiness lives at /api/v1/health.
        health: '/up',
        // Every API route is versioned. There is no unversioned API (ADR-0003).
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, in this order: request id, then pick the customer/admin surface
        // (cookie name, idle lifetime, default guard) before any session middleware runs.
        $middleware->prepend([AssignRequestId::class, SurfaceSession::class]);
        $middleware->api(prepend: [ForceJsonResponse::class, LogApiRequest::class], append: [WrapSuccessEnvelope::class]);
        $middleware->append(SecurityHeaders::class);

        // An API never redirects an unauthenticated caller to a login page: it answers 401 problem+json.
        $middleware->redirectGuestsTo(static fn () => null);
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ?: null);

        // Cookie-session stack for the two authenticated surfaces. Routes opt in by name
        // (see App\Shared\Http\RouteGroups); public endpoints start no session at all.
        $session = [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class, // a changed password ends every other session
            VerifyCsrfToken::class,     // double-submit XSRF token on state-changing requests
        ];
        $middleware->group('surface.customer', $session);
        $middleware->group('surface.admin', $session);

        // Run the customer surface (session or bearer) before authentication, as the session stack would be.
        $middleware->prependToPriorityList(before: StartSession::class, prepend: CustomerSurface::class);

        $middleware->alias([
            'customer.surface' => CustomerSurface::class,
            'auth.customer' => AuthenticateCustomer::class,
            'no-store' => NoStore::class,
            'admin.session' => EnforceAdminSessionLifetime::class,
            'admin.mfa' => RequireAdminMfa::class,
            'verified' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // One error shape for every failure: RFC 9457 problem+json.
        $exceptions->shouldRenderJsonWhen(static fn () => true);
        ProblemRenderer::register($exceptions);
    })->create();

// Shared hosting keeps secrets outside the web root: <home>/domains/envs/ceylon_rewards.env, beside
// <home>/domains/<site>/public_html/backend. When that file exists it replaces backend/.env, so a
// deploy never overwrites production settings and the file is never reachable by URL.
$hostedEnv = dirname(__DIR__, 4).'/envs/ceylon_rewards.env';
if (is_file($hostedEnv)) {
    $app->useEnvironmentPath(dirname($hostedEnv));
    $app->loadEnvironmentFrom(basename($hostedEnv));
}

return $app;
