<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Resources;

use App\Modules\Cards\Models\MembershipCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A card for staff. It identifies the card and its membership but carries no customer
 * details and never any credential: only the 4-character hint kept for support lookups.
 *
 * @mixin MembershipCard
 */
class CardAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'card_number' => $this->card_number,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'credential_hint' => $this->credential_hint,
            'issued_at' => $this->issued_at->toIso8601ZuluString(),
            'activated_at' => $this->activated_at?->toIso8601ZuluString(),
            'assigned_at' => $this->assigned_at?->toIso8601ZuluString(),
            'batch' => $this->whenLoaded('batch', fn () => $this->batch === null ? null : [
                'id' => $this->batch->public_id, 'batch_code' => $this->batch->batch_code,
                'organization' => $this->batch->relationLoaded('organization') ? ['id' => $this->batch->organization->public_id, 'name' => $this->batch->organization->name] : null,
            ]),
            'membership' => $this->whenLoaded('membership', fn () => $this->membership === null ? null : [
                'id' => $this->membership->public_id,
                'membership_number' => $this->membership->membership_number,
                'member_name' => $this->membership->relationLoaded('customer') ? $this->membership->customer->fullName() : null,
            ]),
            'replaced_by' => $this->whenLoaded('replacedBy', fn () => $this->replacedBy?->public_id),
            // Held by a live registration link: kept out of the stock given to other members.
            'reserved' => $this->whenHas('reserved', static fn (mixed $value): bool => (bool) $value),
        ];
    }
}
