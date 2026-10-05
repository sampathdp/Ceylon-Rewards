<?php

declare(strict_types=1);

namespace App\Shared\Security;

/**
 * Keyed hashing for identifiers we need to correlate but must not store raw
 * (client IPs, attempted emails). HMAC-SHA256 with a server-side key: the same
 * input always maps to the same value (so rate analysis works) but the value
 * cannot be reversed or brute-forced from a database leak without the key.
 */
final class IpHasher
{
    public static function ip(?string $ip): string
    {
        return self::hmac('ip|'.($ip ?? 'unknown'));
    }

    public static function identifier(string $email): string
    {
        return self::hmac('id|'.mb_strtolower(trim($email)));
    }

    public static function userAgent(?string $userAgent): ?string
    {
        return $userAgent === null || $userAgent === '' ? null : self::hmac('ua|'.$userAgent);
    }

    private static function hmac(string $value): string
    {
        $key = (string) config('security.hash_key');
        if ($key === '') {
            $key = 'ceylon-rewards-missing-hash-key'; // never an empty key; production boot check requires APP_KEY
        }

        return hash_hmac('sha256', $value, $key);
    }
}
