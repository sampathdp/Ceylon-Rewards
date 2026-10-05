<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Http\Resources;

use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Discounts\Models\PartnerDiscount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The member benefit as the website shows it. Exactly one of `percent`, `fixed` or
 * `benefit` is set, matching `type`. Money is `{amount, currency}` in minor units.
 *
 * @mixin PartnerDiscount
 */
class PublicDiscountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->value,
            'percent' => $this->type === DiscountType::Percentage ? (float) $this->percent_value : null,
            'fixed' => $this->type === DiscountType::FixedAmount
                ? ['amount' => $this->fixed_amount_minor, 'currency' => $this->currency]
                : null,
            'benefit' => $this->type === DiscountType::CustomBenefit ? $this->benefit_description : null,
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
        ];
    }
}
