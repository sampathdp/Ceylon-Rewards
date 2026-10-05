<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Discounts\Http\Resources\PublicDiscountResource;
use App\Modules\Media\Http\Resources\PublicImageResource;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Partners\Models\PartnerLocationHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner as the public website sees it: no status, legal name, contacts,
 * agreements or internal ids. Only active outlets, active categories and currently
 * valid discounts appear (the controller loads just those); every relation shows
 * only when loaded, so the resource can never trigger a query.
 *
 * @mixin Partner
 */
class PartnerPublicResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'name' => $this->business_name,
            'description' => $this->description,
            'website_url' => $this->website_url,
            'is_featured' => $this->is_featured,
            'logo' => $this->whenLoaded('logo', fn () => $this->logo === null ? null : new PublicImageResource($this->logo)),
            'cover' => $this->whenLoaded('cover', fn () => $this->cover === null ? null : new PublicImageResource($this->cover)),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->sortByDesc(static fn ($c): bool => $c->isPrimary())->values()->map(static fn ($c): array => [
                'slug' => $c->slug,
                'name' => $c->name,
                'is_primary' => $c->isPrimary(),
            ])->all()),
            'discounts' => $this->whenLoaded('discounts', fn () => PublicDiscountResource::collection($this->discounts)),
            'locations' => $this->whenLoaded('locations', fn () => $this->locations->map(static fn (PartnerLocation $l): array => [
                'id' => $l->public_id,
                'name' => $l->name,
                'address_line' => $l->address_line,
                'city' => $l->city,
                'district' => ['slug' => $l->district->slug, 'name' => $l->district->name],
                'latitude' => $l->latitude,
                'longitude' => $l->longitude,
                'phone' => $l->phone,
                'is_primary' => $l->is_primary,
                'hours' => $l->relationLoaded('hours') ? $l->hours->map(static fn (PartnerLocationHour $h): array => [
                    'weekday' => $h->weekday, // ISO 8601: 1 = Monday ... 7 = Sunday
                    'opens_at' => substr((string) $h->opens_at, 0, 5),
                    'closes_at' => substr((string) $h->closes_at, 0, 5),
                ])->all() : [],
            ])->all()),
        ];
    }
}
