<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Http\Problems\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin sessions have an absolute cap on top of the idle timeout: however active
 * the admin is, they must sign in again after `absolute_minutes` (default 12 h).
 * The start time is written at login (see AttemptLogin) and cannot be extended.
 */
final class EnforceAdminSessionLifetime
{
    public const SESSION_KEY = 'auth.started_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('admin')->check()) {
            $startedAt = (int) $request->session()->get(self::SESSION_KEY, 0);
            $cap = ((int) config('security.sessions.admin.absolute_minutes')) * 60;

            if ($startedAt === 0 || (now()->timestamp - $startedAt) > $cap) {
                Auth::guard('admin')->logout();
                $request->session()->invalidate();

                throw ProblemException::sessionExpired();
            }
        }

        return $next($request);
    }
}
