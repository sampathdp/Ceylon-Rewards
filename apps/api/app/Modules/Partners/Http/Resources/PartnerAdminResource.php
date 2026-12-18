<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner as admins see it. Explicit fields only: internal ids, contacts and
 * agreement data are never part of this resource. Relations and counts appear
 * only when the controller loaded them, so the resource can never trigger queries.
 *
 * @mixin Partner
 */
class PartnerAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'business_name' => $this->business_name,
            'legal_name' => $this->legal_name,
            'description' => $this->description,
            'website_url' => $this->website_url,
            'status' => $this->status->value,
            'is_featured' => $this->is_featured,
            'source' => $this->source,
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            // Self-registered businesses: who submitted it, so staff can follow up. Admin-only resource.
            'owners' => $this->whenLoaded('owners', fn () => $this->owners->map(static fn ($u): array => [
                'name' => $u->customerProfile?->fullName(), 'email' => $u->email,
            ])->all()),
            'published_at' => $this->published_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'updated_at' => $this->updated_at->toIso8601ZuluString(),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->sortByDesc(static fn ($c): bool => $c->isPrimary())->values()->map(static fn ($c): array => [
                'id' => $c->public_id,
                'slug' => $c->slug,
                'name' => $c->name,
                'is_primary' => $c->isPrimary(),
            ])->all()),
            'locations_count' => $this->whenCounted('locations'),
            'offers_count' => $this->whenCounted('offers'),
        ];
    }
}
