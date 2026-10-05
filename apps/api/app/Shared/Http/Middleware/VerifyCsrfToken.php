<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * CSRF protection for the cookie-authenticated surfaces: every state-changing
 * request must carry the X-XSRF-TOKEN header matching the XSRF-TOKEN cookie
 * (double submit), which only first-party JavaScript on our domain can read.
 *
 * Identical to Laravel's middleware except that tests can switch enforcement on,
 * because the framework otherwise skips the check while running unit tests.
 */
final class VerifyCsrfToken extends PreventRequestForgery
{
    protected function runningUnitTests()
    {
        if (config('security.csrf_enforced_in_tests') === true) {
            return false;
        }

        return parent::runningUnitTests();
    }
}
