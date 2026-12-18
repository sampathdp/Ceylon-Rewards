<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Membership\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * A customer as seen by an admin holding `customers.view`. Still explicit fields:
 * no password hash, tokens or internal id. The full profile (date of birth, address,
 * photo, consent, memberships) appears only on the detail screen, where the
 * controller loaded `memberships`; lists stay lean.
 *
 * @mixin User
 */
class AdminCustomerResource extends JsonResource
{
    /** How long the admin's signed link to the profile photo stays valid. */
    private const PHOTO_LINK_MINUTES = 10;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $profile = $this->customerProfile;
        $detail = $profile !== null && $profile->relationLoaded('memberships');

        return [
            'id' => $this->public_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'first_name' => $profile?->first_name,
            'last_name' => $profile?->last_name,
            'status' => $this->status->value,
            'email_verified' => $this->hasVerifiedEmail(),
            'marketing_opt_in' => (bool) $profile?->marketing_opt_in,
            // Only where the organization was loaded (detail and create), so lists stay one query.
            'organization' => $this->when($profile !== null && $profile->relationLoaded('organization'), fn (): ?array => $profile?->organization === null ? null : [
                'id' => $profile->organization->public_id, 'name' => $profile->organization->name, 'is_platform' => (bool) $profile->organization->is_platform,
            ]),
            ...($detail ? $this->detail($profile) : []),
            'last_login_at' => $this->last_login_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->when($detail, fn (): ?string => $this->updated_at?->toIso8601ZuluString()),
        ];
    }

    /** A short-lived signed link to one of the customer's private photos; null when there is none. */
    private static function photoUrl(?MediaFile $photo): ?string
    {
        return $photo === null ? null : URL::temporarySignedRoute(
            'verify.photo',
            now()->addMinutes(self::PHOTO_LINK_MINUTES),
            ['media' => $photo->public_id],
        );
    }

    /** @return array<string, mixed> */
    private function detail(CustomerProfile $profile): array
    {
        return [
            'email_verified_at' => $this->email_verified_at?->toIso8601ZuluString(),
            'nationality' => $profile->nationality,
            'national_id' => $profile->national_id,
            'passport_number' => $profile->passport_number,
            'date_of_birth' => $profile->date_of_birth?->format('Y-m-d'),
            'address_line' => $profile->address_line,
            'district' => $profile->district === null ? null : ['slug' => $profile->district->slug, 'name' => $profile->district->name],
            'photo_url' => self::photoUrl($profile->photo),
            'verification_photo_url' => self::photoUrl($profile->verificationPhoto),
            'consent_version' => $profile->consent_version,
            'consented_at' => $profile->consented_at?->toIso8601ZuluString(),
            'memberships' => $profile->memberships->map(static fn (Membership $m): array => [
                'id' => $m->public_id,
                'membership_number' => $m->membership_number,
                'status' => $m->status->value,
                'plan' => $m->plan === null ? null : ['id' => $m->plan->public_id, 'name' => $m->plan->name],
                'card_number' => $m->cards
                    ->first(static fn ($c): bool => $c->kind === CardKind::Physical && in_array($c->status, [CardStatus::Active, CardStatus::Pending, CardStatus::Blocked], true))?->card_number,
                'starts_at' => $m->starts_at->toIso8601ZuluString(),
                'expires_at' => $m->expires_at->toIso8601ZuluString(),
            ])->all(),
        ];
    }
}
