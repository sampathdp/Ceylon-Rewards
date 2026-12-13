<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Public;

use App\Modules\Membership\Http\Resources\MembershipPlanResource;
use App\Modules\Membership\Models\MembershipPlan;
use Illuminate\Http\JsonResponse;

/** Plans on sale. A handful of rows by design, so this one list is not paginated. */
final class MembershipPlanController
{
    public function index(): JsonResponse
    {
        $plans = MembershipPlan::query()->active()
            ->whereHas('organization', static fn ($o) => $o->where('is_platform', true))
            ->with(['benefits' => static fn ($q) => $q->orderBy('sort_order')])->get();

        return MembershipPlanResource::collection($plans)->response()
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }
}
