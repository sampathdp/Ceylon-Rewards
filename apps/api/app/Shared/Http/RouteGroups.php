<?php

declare(strict_types=1);

namespace App\Shared\Http;

/**
 * The middleware stacks of the two authenticated surfaces. Routes opt in by name,
 * so which guard, cookie and CSRF rules apply is visible in the route file.
 */
final class RouteGroups
{
    /** Public JSON endpoints that start no session and set no cookie. */
    public const PUBLIC = ['throttle:api'];

    /** Card verification: anonymous, no session or cookie, never cached, strictly rate limited. */
    public const VERIFY = ['throttle:api', 'no-store', 'throttle:card-verify'];

    /** Customer auth endpoints that need the customer session (login, register, logout...). */
    public const CUSTOMER_SESSION = ['throttle:api', 'surface.customer', 'no-store'];

    /**
     * Authenticated customer endpoints, for the website (session cookie + CSRF) and the mobile
     * app (bearer token, no session). See CustomerSurface and AuthenticateCustomer.
     */
    public const CUSTOMER = ['throttle:api', 'customer.surface', 'no-store', 'auth.customer', 'throttle:me'];

    /** Mobile-app sign-in endpoints: no session, no cookie, nothing cached. Rate limits are added per route. */
    public const TOKEN_AUTH = ['throttle:api', 'no-store'];

    /** Admin auth endpoints that need the admin session but not a logged-in admin (login, csrf). */
    public const ADMIN_SESSION = ['throttle:api', 'surface.admin', 'no-store'];

    /** Authenticated admin endpoints. Permission checks (`can:*`) are added per route. */
    public const ADMIN = ['throttle:api', 'surface.admin', 'no-store', 'auth:admin', 'admin.session', 'admin.mfa', 'throttle:admin'];
}
