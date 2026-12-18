<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Resources;

use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Verification\Support\VerificationOutcome;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * The membership profile shown to a signed-in user after a scan. Same envelope as the plain verdict;
 * the `profile` block exists ONLY for an ACTIVE verdict and is a fixed allowlist: name, photo, membership
 * number, plan, organization, term. Never email, phone, address, birth date, ids, price or credentials.
 */
class MembershipProfileResource extends JsonResource
{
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
            'profile' => $outcome->showsMember() ? $this->profile($outcome) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function profile(VerificationOutcome $outcome): array
    {
        $membership = $outcome->card->membership->loadMissing(['plan', 'organization']);
        $customer = CustomerProfile::query()->with('verificationPhoto')->where('user_id', $membership->customer_id)->first();
        $photo = $customer?->verificationPhoto;

        return [
            'name' => $customer?->fullName(),
            'membership_number' => $membership->membership_number,
            'status' => 'ACTIVE',
            'plan' => $membership->plan?->name,
            'organization' => $membership->organization?->name,
            'member_since' => $membership->starts_at->toIso8601ZuluString(),
            'expires_at' => $membership->expires_at->toIso8601ZuluString(),
            'photo_url' => $photo === null ? null : URL::temporarySignedRoute(
                'verify.photo',
                now()->addMinutes(self::PHOTO_LINK_MINUTES),
                ['media' => $photo->public_id],
            ),
        ];
    }
}
