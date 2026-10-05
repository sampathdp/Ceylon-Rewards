<?php

declare(strict_types=1);

namespace App\Modules\Cards\Support;

/**
 * The address a card points to. The token travels in the URL FRAGMENT (after the #):
 * browsers never send a fragment to any server, so it stays out of access logs, CDN
 * logs, proxies and Referer headers (ADR-0008). The page reads it locally and posts it
 * to the API in a request body. QR codes and NFC tags carry the same destination; the
 * NFC form only adds `via=nfc` so the log can tell the two apart.
 *
 * Nothing about the member is in the URL, only the random token.
 */
final class VerificationUrls
{
    public static function qr(string $token): string
    {
        return self::base().'/verify#'.$token;
    }

    public static function nfc(string $token): string
    {
        return self::base().'/verify?via=nfc#'.$token;
    }

    private static function base(): string
    {
        return rtrim((string) config('api.frontends.web'), '/');
    }
}
