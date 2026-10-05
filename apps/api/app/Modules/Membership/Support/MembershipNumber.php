<?php

declare(strict_types=1);

namespace App\Modules\Membership\Support;

/**
 * Printable member identifier, e.g. CRM-7K3F9QXD. Random Crockford base32 (no
 * I, L, O, U), so it is unambiguous to read out and reveals nothing about the
 * member. It is a reference, never an authenticator.
 */
final class MembershipNumber
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public static function generate(): string
    {
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }

        return 'CRM-'.$code;
    }
}
