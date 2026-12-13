<?php

declare(strict_types=1);

namespace App\Shared\Security;

use RuntimeException;

/**
 * Refuses to boot a production process whose security configuration is unsafe.
 * A misconfigured deploy fails loudly at startup instead of running exposed.
 */
final class ProductionGuard
{
    /** @return list<string> Human-readable problems; empty when safe. */
    public static function problems(): array
    {
        $problems = [];

        if (config('app.debug') !== false) {
            $problems[] = 'APP_DEBUG must be false.';
        }
        if ((string) config('app.key') === '') {
            $problems[] = 'APP_KEY must be set.';
        }
        if (! str_starts_with((string) config('app.url'), 'https://')) {
            $problems[] = 'APP_URL must be an HTTPS URL.';
        }
        if (config('database.default') !== 'mysql') {
            $problems[] = 'DB_CONNECTION must be mysql in production.';
        }
        foreach (['database', 'username', 'password'] as $field) {
            if (trim((string) config("database.connections.mysql.{$field}")) === '') {
                $problems[] = "MySQL {$field} must be configured in production.";
            }
        }
        if (config('session.secure') !== true) {
            $problems[] = 'SESSION_SECURE_COOKIE must be true (cookies must be HTTPS-only).';
        }
        if (config('session.http_only') !== true) {
            $problems[] = 'SESSION_HTTP_ONLY must be true.';
        }
        if (! in_array(strtolower((string) config('session.same_site')), ['lax', 'strict'], true)) {
            $problems[] = 'SESSION_SAME_SITE must be lax or strict.';
        }

        $origins = (array) config('cors.allowed_origins');
        if ($origins === []) {
            $problems[] = 'CORS has no allowed origins; set FRONTEND_WEB_URL.';
        }
        foreach ($origins as $origin) {
            if (! is_string($origin) || $origin === '*' || ! str_starts_with($origin, 'https://')) {
                $problems[] = "CORS origin '{$origin}' must be an exact https:// origin (no wildcard, no http).";
            }
        }
        if ((array) config('cors.allowed_origins_patterns') !== [] && config('cors.supports_credentials') === true) {
            $problems[] = 'CORS origin patterns must not be combined with credentials.';
        }

        if ((string) config('security.hash_key') === '') {
            $problems[] = 'IP_HASH_KEY (or APP_KEY) must be set.';
        }

        return $problems;
    }

    public static function assertSafe(): void
    {
        $problems = self::problems();

        if ($problems !== []) {
            throw new RuntimeException("Unsafe production configuration:\n- ".implode("\n- ", $problems));
        }
    }
}
