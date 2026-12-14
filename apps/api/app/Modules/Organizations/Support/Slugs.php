<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Organization slugs: the first path segment of an organization website, so global routes are reserved. */
final class Slugs
{
    public const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const PAGE_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Page addresses the website itself uses (/{organization}/profile is the member profile). */
    public const RESERVED_PAGES = ['profile'];

    /** @return list<string> */
    public static function reserved(): array
    {
        /** @var list<string> $list */
        $list = config('organizations.reserved_slugs', []);

        return $list;
    }

    public static function isReserved(string $slug): bool
    {
        return in_array($slug, self::reserved(), true);
    }

    /** A free, valid slug derived from a name (`acme-co`, then `acme-co-2`, ...). */
    public static function generate(string $name): string
    {
        $base = substr(Str::slug($name), 0, 54) ?: 'organization';
        $base = trim($base, '-');
        if (strlen($base) < 3) {
            $base = str_pad($base, 3, '0');
        }
        $slug = $base;
        for ($n = 2; self::isReserved($slug) || DB::table('organizations')->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    /** A unique membership-number prefix derived from a slug, e.g. `CR/ACME/`. */
    public static function numberPrefix(string $slug): string
    {
        $code = strtoupper(substr((string) preg_replace('/[^a-z0-9]/', '', $slug), 0, 6)) ?: 'ORG';
        $prefix = 'CR/'.$code.'/';
        for ($n = 2; DB::table('organization_membership_settings')->where('number_prefix', $prefix)->exists(); $n++) {
            $prefix = 'CR/'.substr($code, 0, 4).$n.'/';
        }

        return $prefix;
    }

    /**
     * A unique card prefix derived from a slug, e.g. `ACME` (cards ACME-0001, batches ACME-BATCH-2026-001).
     * `CR` belongs to the platform organization and is never given to another one.
     */
    public static function cardPrefix(string $slug): string
    {
        $code = strtoupper(substr((string) preg_replace('/[^a-z0-9]/', '', $slug), 0, 6)) ?: 'ORG';
        $prefix = $code;
        for ($n = 2; $prefix === 'CR' || DB::table('organization_membership_settings')->where('card_prefix', $prefix)->exists(); $n++) {
            $prefix = substr($code, 0, 4).$n;
        }

        return $prefix;
    }
}
