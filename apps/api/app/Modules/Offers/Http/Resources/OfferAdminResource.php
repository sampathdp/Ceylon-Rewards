<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Resources;

use App\Modules\Offers\Models\PartnerOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner offer for admins. The partner appears as a small summary, and only
 * when the controller loaded it (never a lazy query).
 *
 * @mixin PartnerOffer
 */
class OfferAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'summary' => $this->summary,
            'description' => $this->description,
            'cta_label' => $this->cta_label,
            'cta_url' => $this->cta_url,
            'status' => $this->status->value,
            'is_featured' => $this->is_featured,
            'display_order' => $this->display_order,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'updated_at' => $this->updated_at->toIso8601ZuluString(),
            'partner' => $this->whenLoaded('partner', fn () => [
                'id' => $this->partner->public_id,
                'slug' => $this->partner->slug,
                'business_name' => $this->partner->business_name,
            ]),
        ];
    }
}
