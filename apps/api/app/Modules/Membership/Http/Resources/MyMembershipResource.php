<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Resources;

use App\Modules\Membership\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A membership as its own holder sees it. The status shown is the EFFECTIVE one: a
 * membership still marked active after its end date reads as expired, because the
 * scheduled expiry job may not have run yet. No internal ids, history or prices.
 *
 * @mixin Membership
 */
class MyMembershipResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'membership_number' => $this->membership_number,
            'status' => $this->effectiveStatus()->value,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'days_remaining' => max(0, (int) now()->diffInDays($this->expires_at, false)),
            'plan' => $this->whenLoaded('plan', fn () => [
                'name' => $this->plan->name,
                'description' => $this->plan->description,
            ]),
            'organization' => $this->whenLoaded('organization', fn () => $this->ownerView()),
            'programme' => $this->whenLoaded('organization', fn () => $this->ownerView()), // deprecated alias
        ];
    }

    /** @return array<string, mixed>|null */
    private function ownerView(): ?array
    {
        $organization = $this->organization;

        return $organization === null ? null : [
            'name' => $organization->name,
            'slug' => $organization->slug,
            'is_platform' => $organization->is_platform,
            'primary_color' => $organization->branding->color_primary ?? '#DFB74A',
            'secondary_color' => $organization->branding->color_secondary ?? '#060608',
            'logo_url' => $organization->branding?->logo?->url(),
        ];
    }
}
