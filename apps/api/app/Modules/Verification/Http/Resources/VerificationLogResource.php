<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Resources;

use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One verification attempt. The card is identified by its public id and the last
 * four digits of its printed number only; the hashed client IP and the card
 * credential never leave the database. A scan of an unknown token has no card.
 *
 * @mixin VerificationLog
 */
class VerificationLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => hash_hmac('sha256', 'verification-log:'.$this->getKey(), (string) config('app.key')),
            'result' => $this->result->value,
            'channel' => $this->channel->value,
            'verified_at' => $this->verified_at->toIso8601ZuluString(),
            'card' => $this->whenLoaded('card', fn () => $this->card === null ? null : [
                'id' => $this->card->public_id,
                'last4' => substr($this->card->card_number, -4),
            ]),
            'partner' => $this->whenLoaded('partner', fn () => $this->partner === null ? null : [
                'id' => $this->partner->public_id,
                'name' => $this->partner->business_name,
            ]),
            'location' => $this->whenLoaded('location', fn () => $this->location === null ? null : [
                'id' => $this->location->public_id,
                'name' => $this->location->name,
            ]),
        ];
    }
}
