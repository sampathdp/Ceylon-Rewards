<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Resources;

use App\Modules\Discounts\Http\Resources\PublicDiscountResource;
use App\Modules\Media\Http\Resources\PublicImageResource;
use App\Modules\Offers\Models\PartnerOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A running partner offer for the website. The partner is a small summary (slug,
 * name, cover) and the linked discount, if any, is the public discount shape.
 *
 * @mixin PartnerOffer
 */
class OfferPublicResource extends JsonResource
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
            'is_featured' => $this->is_featured,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'partner' => $this->whenLoaded('partner', fn () => [
                'slug' => $this->partner->slug,
                'name' => $this->partner->business_name,
                'cover' => $this->partner->relationLoaded('cover') && $this->partner->cover !== null ? new PublicImageResource($this->partner->cover) : null,
                'categories' => $this->partner->relationLoaded('categories')
                    ? $this->partner->categories->map(static fn ($c): array => ['slug' => $c->slug, 'name' => $c->name])->all()
                    : [],
            ]),
            'discount' => $this->whenLoaded('discount', fn () => $this->discount === null ? null : new PublicDiscountResource($this->discount)),
        ];
    }
}
