<?php

declare(strict_types=1);

namespace App\Modules\Cards\Support;

/**
 * Secure identifiers for membership cards (ADR-0008).
 *
 * What QR/NFC carries is a random 128-bit token. It is not derived from, and
 * contains nothing about, the customer, membership, email or phone. Only its
 * SHA-256 hash is stored, so a database leak does not yield usable cards. The
 * printed card number is a separate, non-secret reference.
 */
final class CardCredentials
{
    /**
     * @return array{token: string, hash: string, hint: string}
     */
    public static function generate(): array
    {
        $token = bin2hex(random_bytes(16));

        return ['token' => $token, 'hash' => self::hash($token), 'hint' => substr($token, -4)];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * 16 digits: "99" prefix + 13 random digits + Luhn check digit. The 9x range is
     * reserved for national use, so numbers cannot collide with real payment cards.
     */
    public static function generateCardNumber(): string
    {
        $body = '99';
        for ($i = 0; $i < 13; $i++) {
            $body .= (string) random_int(0, 9);
        }

        return $body.self::luhnCheckDigit($body);
    }

    public static function isValidCardNumber(string $number): bool
    {
        if (preg_match('/^\d{16}$/', $number) !== 1) {
            return false;
        }

        return self::luhnCheckDigit(substr($number, 0, 15)) === (int) $number[15];
    }

    private static function luhnCheckDigit(string $digits): int
    {
        $sum = 0;
        $double = true; // the digit next to the (missing) check digit is doubled
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = ! $double;
        }

        return (10 - ($sum % 10)) % 10;
    }
}
