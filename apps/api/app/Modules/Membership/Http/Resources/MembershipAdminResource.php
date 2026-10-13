<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Resources;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Membership\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A membership for admins, with the customer's name and email (needed to find and
 * serve the member) but never the password hash, date of birth or address.
 * `customer`, `plan`, `history` and `renewals` appear only when the controller loaded them.
 *
 * @mixin Membership
 */
class MembershipAdminResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'membership_number' => $this->membership_number,
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'expires_at' => $this->expires_at->toIso8601ZuluString(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
            // The working physical card (a number printed on a card from a batch), when `cards` was loaded.
            'card_number' => $this->whenLoaded('cards', fn () => $this->cards
                ->first(static fn ($c): bool => $c->kind === CardKind::Physical && in_array($c->status, [CardStatus::Active, CardStatus::Pending, CardStatus::Blocked], true))?->card_number),
            'plan' => $this->whenLoaded('plan', fn () => [
                'id' => $this->plan->public_id,
                'code' => $this->plan->code,
                'name' => $this->plan->name,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->user->public_id,
                'name' => $this->customer->fullName(),
                'email' => $this->customer->user->email,
            ]),
            'history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(static fn ($h): array => [
                'from' => $h->from_status?->value,
                'to' => $h->to_status->value,
                'reason' => $h->reason,
                'at' => $h->created_at->toIso8601ZuluString(),
            ])->all()),
            'renewals' => $this->whenLoaded('renewals', fn () => $this->renewals->map(static fn ($r): array => [
                'id' => $r->public_id,
                'kind' => $r->kind->value,
                'price' => ['amount' => $r->price_minor, 'currency' => $r->currency],
                'new_expires_at' => $r->new_expires_at->toIso8601ZuluString(),
                'purchased_at' => $r->purchased_at->toIso8601ZuluString(),
            ])->all()),
        ];
    }
}
