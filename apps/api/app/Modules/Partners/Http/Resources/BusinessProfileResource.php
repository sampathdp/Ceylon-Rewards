<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A business as its own owner sees it. `status` tells them where it is in review (draft = waiting for
 * approval, active = live). No internal ids, no agreements, no admin fields.
 *
 * @mixin Partner
 */
class BusinessProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $contact = $this->relationLoaded('contacts') ? $this->contacts->firstWhere('is_primary', true) : null;

        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'business_name' => $this->business_name,
            'legal_name' => $this->legal_name,
            'description' => $this->description,
            'website_url' => $this->website_url,
            'status' => $this->status->value,
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            'published_at' => $this->published_at?->toIso8601ZuluString(),
            'contact_phone' => $contact?->phone,
            'contact_email' => $contact?->email,
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(static fn ($c): array => [
                'id' => $c->public_id, 'slug' => $c->slug, 'name' => $c->name, 'is_primary' => $c->isPrimary(),
            ])->values()->all()),
        ];
    }
}
