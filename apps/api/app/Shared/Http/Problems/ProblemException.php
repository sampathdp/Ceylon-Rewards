<?php

declare(strict_types=1);

namespace App\Shared\Http\Problems;

use RuntimeException;

/**
 * A domain failure with a stable machine-readable `code`, rendered as RFC 9457
 * problem+json by ProblemRenderer. Clients branch on `code`, never on the text.
 */
class ProblemException extends RuntimeException
{
    /** @param  array<string, string>  $headers */
    public function __construct(
        public readonly int $status,
        public readonly string $problemCode,
        public readonly string $title,
        string $detail,
        public readonly array $headers = [],
    ) {
        parent::__construct($detail);
    }

    /** Wrong email or password, unknown account, or an inactive account: all indistinguishable on purpose. */
    public static function invalidCredentials(): self
    {
        return new self(401, 'invalid_credentials', 'Invalid credentials', 'The email or password is incorrect.');
    }

    /** Wrong, expired, used or never-issued code: indistinguishable on purpose. */
    public static function invalidOtp(): self
    {
        return new self(401, 'invalid_otp', 'Invalid code', 'The code is incorrect or has expired. Request a new one.');
    }

    public static function emailUnverified(): self
    {
        return new self(403, 'email_unverified', 'Email not verified', 'Verify your email address to use this feature.');
    }

    public static function sessionExpired(): self
    {
        return new self(401, 'session_expired', 'Session expired', 'Your session has expired. Sign in again.');
    }

    public static function conflict(string $code, string $detail): self
    {
        return new self(409, $code, 'Conflict', $detail);
    }

    public static function forbidden(string $code, string $detail): self
    {
        return new self(403, $code, 'Forbidden', $detail);
    }
}
