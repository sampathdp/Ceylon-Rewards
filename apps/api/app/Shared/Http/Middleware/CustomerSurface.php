<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Symfony\Component\HttpFoundation\Response;

/**
 * The customer surface for authenticated `/me` routes, used by both clients:
 *
 * - Browser (no `Authorization: Bearer`): the cookie-session stack registered as the
 *   `surface.customer` group runs exactly as before (cookie encryption, session, CSRF).
 * - Mobile app (`Authorization: Bearer crt_...`): no session is started and no cookie is
 *   read or set. CSRF is a cookie-auth attack, so it does not apply; AuthenticateCustomer
 *   then accepts ONLY the token guard for this request, so a cookie riding along with a
 *   bearer header can never authenticate without the CSRF check.
 */
final class CustomerSurface
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::usesBearer($request)) {
            return $next($request);
        }

        return (new Pipeline(app()))
            ->send($request)
            ->through(app('router')->getMiddlewareGroups()['surface.customer'])
            ->then($next);
    }

    public static function usesBearer(Request $request): bool
    {
        return $request->bearerToken() !== null;
    }
}
