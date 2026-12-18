<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Resources;

use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Verification\Support\VerificationOutcome;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * The only thing a scan ever returns. Every outcome has the same envelope; a `member`
 * block exists ONLY for an ACTIVE verdict and holds exactly what a partner needs to
 * check a person against a card: name, photo, membership number, expiry. It never
 * carries email, phone, address, birth date, ids, plan, price, history, card number
 * or any credential. A failed verdict says nothing about who owns the card.
 */
class VerificationResource extends JsonResource
{
    /** How long the photo link works: long enough to render the page, too short to pass around. */
    private const PHOTO_LINK_MINUTES = 2;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var VerificationOutcome $outcome */
        $outcome = $this->resource;

        return [
            'result' => $outcome->display->value,
            'valid' => $outcome->display->isValid(),
            'headline' => $outcome->display->headline(),
            'member' => $outcome->showsMember() ? $this->member($outcome) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function member(VerificationOutcome $outcome): array
    {
        $membership = $outcome->card->membership;
        // The verification photo (live selfie or staff face photo), never the member's chosen profile picture.
        $profile = CustomerProfile::query()->with('verificationPhoto')->where('user_id', $membership->customer_id)->first();
        $photo = $profile?->verificationPhoto;

        return [
            'name' => $profile?->fullName(),
            'membership_number' => $membership->membership_number,
            'status' => 'ACTIVE',
            'expires_at' => $membership->expires_at->toIso8601ZuluString(),
            'photo_url' => $photo === null ? null : URL::temporarySignedRoute(
                'verify.photo',
                now()->addMinutes(self::PHOTO_LINK_MINUTES),
                ['media' => $photo->public_id],
            ),
        ];
    }
}
