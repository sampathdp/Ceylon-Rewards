<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

/**
 * Format checks for the identity documents collected at registration. These prove a number is
 * well-formed, not that it was issued: there is no public registry to check against.
 */
final class IdentityDocument
{
    public const SRI_LANKAN = 'sri_lankan';

    public const FOREIGN = 'foreign';

    /** Uppercase, no spaces or dashes. */
    public static function normalize(?string $value): string
    {
        return strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $value));
    }

    /**
     * Sri Lankan NIC: old 9 digits + V/X, or new 12 digits. The year and the day-of-year
     * (1-366 male, 501-866 female) are checked, so a random number string is rejected.
     */
    public static function validNic(string $nic): bool
    {
        if (preg_match('/^(\d{2})(\d{3})\d{4}[VX]$/', $nic, $m) === 1) {
            $year = 1900 + (int) $m[1];
            $days = (int) $m[2];
        } elseif (preg_match('/^(\d{4})(\d{3})\d{5}$/', $nic, $m) === 1) {
            $year = (int) $m[1];
            $days = (int) $m[2];
        } else {
            return false;
        }

        if ($year < 1900 || $year > (int) date('Y')) {
            return false;
        }
        if ($days > 500) {
            $days -= 500;
        }

        return $days >= 1 && $days <= 366;
    }

    /** Passport number: 6-9 letters/digits with at least one digit (covers the ICAO range). */
    public static function validPassport(string $passport): bool
    {
        return preg_match('/^(?=.*\d)[A-Z0-9]{6,9}$/', $passport) === 1;
    }
}
