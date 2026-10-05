<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Resources;

use App\Modules\Membership\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sellable plan. Money is `{amount, currency}` in minor units (API-ARCHITECTURE §3).
 *
 * @mixin MembershipPlan
 */
class MembershipPlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'duration_months' => $this->duration_months,
            'price' => ['amount' => $this->price_minor, 'currency' => $this->currency],
            'benefits' => $this->whenLoaded('benefits', fn () => $this->benefits->pluck('body')->all()),
        ];
    }
}
