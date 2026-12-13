<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

/** RFC 6238 SHA-1 TOTP, 30-second steps and six digits (widely supported by authenticator apps). */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $result = '';
        foreach (str_split($bits, 5) as $chunk) {
            $result .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $result;
    }

    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        if (preg_match('/^[0-9]{6}$/D', $code) !== 1) {
            return false;
        }
        $step = intdiv($timestamp ?? time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            if (hash_equals(self::at($secret, $step + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    public static function at(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $char) {
            $position = strpos(self::ALPHABET, $char);
            if ($position === false) {
                return '------';
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $key .= chr(bindec($chunk));
            }
        }
        $counter = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
        $digest = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($digest[19]) & 0x0F;
        $number = (unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF) % 1000000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
