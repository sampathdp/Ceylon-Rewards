<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * One structured access-log line per API request (API-ARCHITECTURE §9): who, which
 * route, what status, how long. It never records the body, headers, cookies, query
 * string or the concrete path (signed links and ids live there); it logs the route
 * *pattern* and name, so lines are safe to ship and easy to aggregate.
 */
final class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('started_at', hrtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $started = $request->attributes->get('started_at');
        $route = $request->route();
        $status = $response->getStatusCode();
        $user = $request->user();

        Log::log(
            $status >= 500 ? 'error' : ($status >= 400 ? 'notice' : 'info'),
            'api.request',
            [
                'method' => $request->method(),
                'route' => $route?->getName(),
                'uri' => $route?->uri(),
                'status' => $status,
                'duration_ms' => is_int($started) ? (int) round((hrtime(true) - $started) / 1_000_000) : null,
                'actor_type' => $user instanceof User ? $user->type->value : 'anonymous',
                'actor_id' => $user instanceof User ? $user->public_id : null,
            ],
        );
    }
}
