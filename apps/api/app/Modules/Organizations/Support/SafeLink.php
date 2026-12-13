<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

/**
 * Links an administrator may put on a website: http(s), mailto, tel, a site-relative path or a fragment.
 * `javascript:`, `data:`, protocol-relative (`//host`) and anything with whitespace or control characters
 * are refused.
 */
final class SafeLink
{
    public const MAX = 500;

    public static function valid(string $href): bool
    {
        if ($href === '' || strlen($href) > self::MAX || preg_match('/[\s\x00-\x1F\x7F]/', $href)) {
            return false;
        }
        if (preg_match('#^https?://#i', $href)) {
            $host = parse_url($href, PHP_URL_HOST);

            return filter_var($href, FILTER_VALIDATE_URL) !== false && is_string($host) && $host !== '';
        }
        if (str_starts_with($href, 'mailto:')) {
            return filter_var(substr($href, 7), FILTER_VALIDATE_EMAIL) !== false;
        }
        if (str_starts_with($href, 'tel:')) {
            return (bool) preg_match('/^tel:\+?[0-9()-]{3,30}$/', $href);
        }
        if (str_starts_with($href, '#')) {
            return (bool) preg_match('/^#[A-Za-z0-9_-]{0,80}$/', $href);
        }

        // Site-relative path: one leading slash, never "//" or a backslash trick.
        return (bool) preg_match('/^\/(?![\/\\\\])[A-Za-z0-9._~!$&\'()*+,;=:@%\/?#-]*$/', $href);
    }
}
