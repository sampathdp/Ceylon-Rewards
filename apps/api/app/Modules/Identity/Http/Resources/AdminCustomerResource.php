<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A customer as seen by an admin holding `customers.view`. Still explicit fields:
 * no password hash, tokens, internal id or date of birth.
 *
 * @mixin User
 */
class AdminCustomerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $profile = $this->customerProfile;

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
            'last_login_at' => $this->last_login_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
