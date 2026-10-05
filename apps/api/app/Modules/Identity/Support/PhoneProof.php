<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

/**
 * Proof that someone entered the SMS code sent to a phone number, so registration can accept the
 * number without the account existing yet. Stateless: `<phone>|<expiry>` signed with the server's
 * hash key. It is bound to one number and expires quickly; it grants nothing but "this number was
 * confirmed", and the registration endpoint is the only place that reads it.
 */
final class PhoneProof
{
    private const VALID_SECONDS = 900;

    public static function issue(string $phone): string
    {
        $payload = $phone.'|'.(now()->getTimestamp() + self::VALID_SECONDS);

        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=').'.'.self::sign($payload);
    }

    public static function valid(string $token, string $phone): bool
    {
        [$encoded, $signature] = array_pad(explode('.', $token, 2), 2, '');
        $payload = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($payload === false || $signature === '' || ! hash_equals(self::sign($payload), $signature)) {
            return false;
        }

        [$tokenPhone, $expires] = array_pad(explode('|', $payload, 2), 2, '');

        return hash_equals($phone, $tokenPhone) && (int) $expires >= now()->getTimestamp();
    }

    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', 'phone-proof|'.$payload, (string) config('security.hash_key'));
    }
}
