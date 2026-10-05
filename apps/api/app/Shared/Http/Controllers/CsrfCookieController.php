<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Starts the surface session and lets the CSRF middleware attach the XSRF-TOKEN
 * cookie. First-party JavaScript calls this once, then echoes the cookie value in
 * the X-XSRF-TOKEN header on every state-changing request.
 */
final class CsrfCookieController
{
    public function __invoke(): Response
    {
        return response()->noContent();
    }
}
