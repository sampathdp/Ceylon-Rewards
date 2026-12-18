<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A customer's own account. Explicit fields only: no internal id, no password
 * hash, no remember token, no status internals.
 *
 * @mixin User
 */
class CustomerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $profile = $this->customerProfile;

        return [
            'id' => $this->public_id,
            'type' => 'customer',
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'phone' => $this->phone,
            'first_name' => $profile?->first_name,
            'last_name' => $profile?->last_name,
            'nationality' => $profile?->nationality,
            'national_id' => $profile?->national_id,
            'passport_number' => $profile?->passport_number,
            'date_of_birth' => $profile?->date_of_birth?->format('Y-m-d'),
            'address_line' => $profile?->address_line,
            'district' => $profile?->district?->slug,
            'has_photo' => $profile?->photo_media_file_id !== null,
            'marketing_opt_in' => (bool) $profile?->marketing_opt_in,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
