<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Public;

use App\Modules\Offers\Http\Resources\OfferPublicResource;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationWebsite;
use App\Modules\Organizations\Services\OrganizationCatalogue;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Services\SitePresenter;
use App\Modules\Organizations\Support\Slugs;
use App\Modules\Partners\Http\Resources\PartnerPublicResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Published organization websites. Anything that is not an active, non-platform organization with a
 * published website answers 404, exactly like an unknown slug, so draft and suspended sites leak nothing.
 */
final class SiteController
{
    private const CACHE_CONTROL = 'public, max-age=60, s-maxage=120, stale-while-revalidate=300';

    public function __construct(private readonly SitePresenter $presenter, private readonly SiteCache $cache) {}

    /** Published sites with their page paths: build-time static params and the sitemap. */
    public function index(): JsonResponse
    {
        $sites = Organization::query()->where('is_platform', false)->where('status', 'active')
            ->whereHas('website', static fn ($q) => $q->where('status', 'published'))
            ->with(['pages' => static fn ($q) => $q->where('status', 'published')->where('is_visible', true)->orderBy('sort_order')])
            ->orderBy('slug')->limit(1000)->get();

        return response()->json(['data' => $sites->map(fn (Organization $o): array => [
            'slug' => $o->slug, 'name' => $o->name,
            'pages' => $o->pages->map(fn ($p): array => ['slug' => $p->slug, 'path' => $this->presenter->pagePath($o, $p->slug),
                'updated_at' => $p->published_at?->toIso8601ZuluString()])->values()->all(),
        ])->values()])->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function show(string $site): JsonResponse
    {
        [$organization, $website] = $this->resolve($site);

        return response()->json(['data' => $this->cache->remember($website, 'site', fn (): array => $this->presenter->site($organization))])
            ->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function page(string $site, string $page): JsonResponse
    {
        [$organization, $website] = $this->resolve($site);
        abort_unless((bool) preg_match(Slugs::PAGE_PATTERN, $page) && strlen($page) <= 60, 404);
        $payload = $this->cache->remember($website, 'page:'.$page, fn (): ?array => $this->presenter->page($organization, $page));
        abort_if($payload === null, 404);

        return response()->json(['data' => $payload])->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function membership(string $site): JsonResponse
    {
        [$organization, $website] = $this->resolve($site);

        return response()->json(['data' => $this->cache->remember($website, 'membership', fn (): array => $this->presenter->membership($organization))])
            ->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function partners(Request $request, string $site, OrganizationCatalogue $catalogue): JsonResponse
    {
        [$organization] = $this->resolve($site);
        $filters = $this->filters($request);
        $query = $catalogue->partners($organization);
        if ($filters['featured'] !== null) {
            $query->where('is_featured', $filters['featured']);
        }
        if ($filters['category'] !== null) {
            $query->whereHas('categories', static fn ($q) => $q->where('partner_categories.slug', $filters['category']));
        }
        if ($filters['q'] !== null) {
            $query->search($filters['q']);
        }
        $page = $query->orderByDesc('is_featured')->orderBy('business_name')->orderBy('id')->paginate($filters['per_page'])->withQueryString();

        return PartnerPublicResource::collection($page)->response()->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function offers(Request $request, string $site, OrganizationCatalogue $catalogue): JsonResponse
    {
        [$organization] = $this->resolve($site);
        $filters = $this->filters($request);
        $query = $catalogue->offers($organization);
        if ($filters['featured'] !== null) {
            $query->where('is_featured', $filters['featured']);
        }
        if ($filters['category'] !== null) {
            $category = $filters['category'];
            $query->whereHas('partner.categories', static fn ($q) => $q->where('partner_categories.slug', $category));
        }
        if ($filters['q'] !== null) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(static fn ($q) => $q->where('title', 'like', $term)->orWhere('summary', 'like', $term));
        }
        $page = $query->orderByDesc('is_featured')->orderBy('display_order')->orderByDesc('starts_at')->orderBy('id')
            ->paginate($filters['per_page'])->withQueryString();

        return OfferPublicResource::collection($page)->response()->header('Cache-Control', self::CACHE_CONTROL);
    }

    /** @return array{0: Organization, 1: OrganizationWebsite} */
    private function resolve(string $slug): array
    {
        abort_unless((bool) preg_match(Slugs::PATTERN, $slug) && strlen($slug) <= 80, 404);
        $organization = Organization::query()->where('slug', $slug)->where('is_platform', false)->where('status', 'active')
            ->with('website')->first();
        $website = $organization?->website;
        abort_if($organization === null || $website === null || $website->status !== 'published', 404);

        return [$organization, $website];
    }

    /** @return array{q: string|null, category: string|null, featured: bool|null, per_page: int} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'featured' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'page' => ['nullable', 'integer', 'between:1,1000'],
        ]);
        $featured = $data['featured'] ?? null;

        return [
            'q' => isset($data['q']) && trim($data['q']) !== '' ? trim($data['q']) : null,
            'category' => $data['category'] ?? null,
            'featured' => $featured === null ? null : in_array($featured, ['1', 'true'], true),
            'per_page' => (int) ($data['per_page'] ?? 12),
        ];
    }
}
