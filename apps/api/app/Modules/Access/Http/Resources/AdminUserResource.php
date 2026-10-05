<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Resources;

use App\Modules\Access\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An admin account as seen by another admin with `users.view`.
 *
 * @mixin User
 */
class AdminUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $profile = $this->adminProfile;

        return [
            'id' => $this->public_id,
            'email' => $this->email,
            'name' => $profile?->display_name,
            'job_title' => $profile?->job_title,
            'status' => $this->status->value,
            'last_login_at' => $this->last_login_at?->toIso8601ZuluString(),
            'roles' => $profile === null ? [] : $profile->roles->map(fn (Role $role): array => [
                'name' => $role->name,
                'label' => $role->label,
            ])->values()->all(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
