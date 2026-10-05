<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Public;

use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Http\JsonResponse;

/** Active categories with how many active partners each has. A short fixed list, so not paginated. */
final class CategoryController
{
    public function index(): JsonResponse
    {
        $categories = PartnerCategory::query()->active()
            ->withCount(['partners as partners_count' => static fn ($q) => $q->where('partners.status', PartnerStatus::Active->value)->whereNull('partners.deleted_at')])
            ->get();

        return response()->json(['data' => $categories->map(static fn (PartnerCategory $c): array => [
            'id' => $c->public_id,
            'slug' => $c->slug,
            'name' => $c->name,
            'description' => $c->description,
            'icon_key' => $c->icon_key,
            'partners_count' => (int) $c->getAttribute('partners_count'),
        ])->all()])->header('Cache-Control', PartnerController::CACHE_CONTROL);
    }
}
