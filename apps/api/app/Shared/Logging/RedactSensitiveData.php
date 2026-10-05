<?php

declare(strict_types=1);

namespace App\Shared\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Last line of defence for logs: any context or extra key that looks like a
 * secret or personal data is replaced before the record is written. Callers
 * should still not pass such values; this catches the careless case.
 *
 * Matching is by key name (substring, case-insensitive), at any depth.
 */
final class RedactSensitiveData implements ProcessorInterface
{
    public const MASK = '[redacted]';

    /** Credentials, tokens and card/QR secrets (see ADR-0008), plus contact details of customers. */
    private const KEYS = [
        'password', 'passwd', 'token', 'secret', 'authorization', 'cookie', 'credential', 'otp', 'mfa',
        'api_key', 'apikey', 'card_number', 'email', 'phone', 'date_of_birth', 'address',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            context: $this->redact($record->context),
            extra: $this->redact($record->extra),
        );
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $values[$key] = self::MASK;
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }

    private function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        foreach (self::KEYS as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        // Short words are matched as whole tokens, so `description` is not caught; a keyed hash of an
        // IP (`ip_hash`) is the safe, loggable form of one.
        return ! str_contains($key, 'hash') && preg_match('/(^|[_\-.])(qr|ip)($|[_\-.])/', $key) === 1;
    }
}
