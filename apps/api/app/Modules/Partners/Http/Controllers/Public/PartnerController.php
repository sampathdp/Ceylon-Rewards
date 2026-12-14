<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Public;

use App\Modules\Partners\Http\Requests\ListPublicPartnersRequest;
use App\Modules\Partners\Http\Resources\PartnerPublicResource;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** The public partner directory: active partners only, cacheable, no session. */
final class PartnerController
{
    public const CACHE_CONTROL = 'public, max-age=60, s-maxage=300, stale-while-revalidate=600';

    public function index(ListPublicPartnersRequest $request): JsonResponse
    {
        $query = $this->publicQuery();

        self::filter($query, $request);

        $page = $query->orderByDesc('is_featured')->orderBy('business_name')->orderBy('id')
            ->paginate($request->perPage())->withQueryString();

        return PartnerPublicResource::collection($page)->response()->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function show(string $slug): JsonResponse
    {
        $partner = $this->publicQuery()->where('slug', $slug)->firstOrFail();

        return (new PartnerPublicResource($partner))->response()->header('Cache-Control', self::CACHE_CONTROL);
    }

    /**
     * The directory filters, shared with the organization catalogue.
     *
     * @param  Builder<Partner>  $query
     */
    public static function filter(Builder $query, ListPublicPartnersRequest $request): void
    {
        if (($featured = $request->featured()) !== null) {
            $query->where('is_featured', $featured);
        }
        if (($category = $request->category()) !== null) {
            $query->whereHas('categories', static fn ($q) => $q->where('partner_categories.slug', $category));
        }
        if (($district = $request->district()) !== null) {
            $query->whereHas('locations', static fn ($q) => $q->where('status', 'active')
                ->whereHas('district', static fn ($d) => $d->where('slug', $district)));
        }
        if (($term = $request->search()) !== null) {
            $query->search($term);
        }
    }

    /** @return Builder<Partner> */
    public static function publicQuery(): Builder
    {
        return Partner::query()->active()->with([
            'logo' => static fn ($q) => $q->select('id', 'public_id', 'disk', 'path', 'width', 'height', 'alt_text', 'visibility'),
            'cover' => static fn ($q) => $q->select('id', 'public_id', 'disk', 'path', 'width', 'height', 'alt_text', 'visibility'),
            'categories' => static fn ($q) => $q->where('partner_categories.is_active', true),
            'discounts' => static fn ($q) => $q->active()->orderByDesc('percent_value')->orderBy('id'),
            'locations' => static fn ($q) => $q->where('status', 'active')->orderByDesc('is_primary')->orderBy('name'),
            'locations.district',
            'locations.hours' => static fn ($q) => $q->orderBy('weekday')->orderBy('opens_at'),
        ]);
    }
}
