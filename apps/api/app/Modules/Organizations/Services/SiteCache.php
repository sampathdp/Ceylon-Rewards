<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationWebsite;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Public website payload cache. Keys contain the organization id and its website content_version, so
 * one organization can never read another's entry and bumping the version invalidates every entry of
 * that organization at once (old entries simply expire).
 */
final class SiteCache
{
    /**
     * @template T
     *
     * @param  Closure(): T  $build
     * @return T
     */
    public function remember(OrganizationWebsite $website, string $part, Closure $build): mixed
    {
        $key = sprintf('org-site:%d:%d:%s', $website->organization_id, $website->content_version, $part);

        return Cache::remember($key, (int) config('organizations.public_cache_ttl', 600), $build);
    }

    /** Invalidates the public cache of one organization. Call inside the transaction that changes it. */
    public function bump(Organization|int $organization): void
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;
        OrganizationWebsite::query()->where('organization_id', $id)->increment('content_version');
    }
}
