<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware that runs before any session middleware and decides which
 * "surface" a request belongs to from its path:
 *
 *   /api/v1/admin/...   -> admin     (cookie cr_admin_session, short idle, guard admin)
 *   everything else     -> customer  (cookie cr_session, guard customer)
 *
 * It points Laravel's session cookie name, idle lifetime and default guard at the
 * surface, so the two audiences never share a cookie, a session or a guard.
 */
final class SurfaceSession
{
    public const ADMIN = 'admin';

    public const CUSTOMER = 'customer';

    public function handle(Request $request, Closure $next): Response
    {
        $surface = self::for($request);
        $settings = config("security.sessions.{$surface}");

        config([
            'session.cookie' => $settings['cookie'],
            'session.lifetime' => $settings['idle_minutes'],
        ]);
        // The session store captured its cookie name when it was first built; point it at this surface.
        app('session')->driver()->setName($settings['cookie']);
        Auth::shouldUse($surface);
        $request->attributes->set('surface', $surface);

        return $next($request);
    }

    public static function for(Request $request): string
    {
        return $request->is('api/v1/admin', 'api/v1/admin/*') ? self::ADMIN : self::CUSTOMER;
    }
}
