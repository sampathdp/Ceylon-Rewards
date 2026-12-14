<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * `auth:customer` for routes served to both the website and the mobile app. The client picks
 * the credential, never both: a bearer header means the token guard only (the session stack did
 * not run, see CustomerSurface); otherwise the cookie-session guard only.
 */
final class AuthenticateCustomer extends Authenticate
{
    /**
     * @param  Request  $request
     * @param  array<int, string>  $guards  ignored: the credential the request carries decides
     */
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, [CustomerSurface::usesBearer($request) ? 'customer_token' : 'customer']);
    }
}
