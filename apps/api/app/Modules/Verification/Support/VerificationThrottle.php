<?php

declare(strict_types=1);

namespace App\Modules\Verification\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Brute-force guard on top of the request rate limit. The request limiter caps how
 * fast a client may ask; this one caps how many WRONG tokens it may try. Tokens are
 * 128-bit random, so guessing is hopeless anyway, but a client that keeps presenting
 * unknown or malformed tokens is scanning, and is locked out for a while. Valid, expired
 * or blocked cards never count: those are real credentials in real use.
 */
final class VerificationThrottle
{
    private static function key(string $ipHash): string
    {
        return 'card-verify-invalid|'.$ipHash;
    }

    /** Seconds until the client may try again, or null when it is not locked out. */
    public function lockedFor(string $ipHash): ?int
    {
        $max = (int) config('security.rate_limits.card_verify.invalid_per_window');

        return RateLimiter::tooManyAttempts(self::key($ipHash), $max) ? RateLimiter::availableIn(self::key($ipHash)) : null;
    }

    public function recordInvalid(string $ipHash): void
    {
        RateLimiter::hit(self::key($ipHash), (int) config('security.rate_limits.card_verify.window_seconds'));
    }

    /** True once per minute per client, so a lockout is logged without letting an attacker flood the log table. */
    public function shouldLogLockout(string $ipHash): bool
    {
        return Cache::add('card-verify-lockout-logged|'.$ipHash, 1, 60);
    }
}
